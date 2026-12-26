<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberPanelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function registrationPayload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Raka Pratama',
            'email' => 'raka@example.com',
            'phone' => '081298765432',
            'gender' => 'Laki-laki',
            'birth_date' => '1995-05-12',
            'emergency_name' => 'Sari Pratama',
            'emergency_phone' => '081311112222',
            'jersey_size' => 'L',
            'category' => '10K',
            'notes' => 'Tidak ada catatan kesehatan.',
            'terms' => '1',
        ], $overrides);
    }

    public function test_dashboard_lists_only_registrations_linked_to_the_member(): void
    {
        $member = User::factory()->create(['name' => 'Raka Pratama']);
        $other = User::factory()->create();
        $eventA = Event::factory()->create(['title' => 'Long Run Pagi', 'slug' => 'long-run-pagi']);
        $eventB = Event::factory()->create(['title' => 'Trail Malam', 'slug' => 'trail-malam']);

        Registration::factory()->for($eventA)->create([
            'user_id' => $member->id,
            'code' => 'GR-OWN234',
            'full_name' => 'Raka Pratama',
        ]);
        Registration::factory()->for($eventB)->create([
            'user_id' => $other->id,
            'code' => 'GR-OTH234',
            'full_name' => 'Nama Lain',
        ]);

        $this->actingAs($member)->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('Halo, Raka Pratama')
            ->assertSee('Long Run Pagi')
            ->assertSee('GR-OWN234')
            ->assertSee('1 tiket tertaut')
            ->assertSee(route('registrations.ticket', 'GR-OWN234'), false)
            ->assertDontSee('Trail Malam')
            ->assertDontSee('GR-OTH234')
            ->assertDontSee('Nama Lain');
    }

    public function test_member_can_claim_only_registrations_matching_their_email(): void
    {
        $member = User::factory()->create(['email' => 'raka@example.com']);
        $other = User::factory()->create(['email' => 'lain@example.com']);

        $matching = Registration::factory()->create([
            'code' => 'GR-MATCH2',
            'email' => 'Raka@Example.com',
            'user_id' => null,
        ]);
        $wrongEmail = Registration::factory()->create([
            'code' => 'GR-WRONG2',
            'email' => 'orang.lain@example.com',
            'user_id' => null,
        ]);
        $takenByOther = Registration::factory()->create([
            'code' => 'GR-TAKEN2',
            'email' => 'raka@example.com',
            'user_id' => $other->id,
        ]);

        $this->actingAs($member)->post(route('member.tickets.claim'), ['code' => 'GR-WRONG2'])
            ->assertSessionHasErrors('code');
        $this->assertNull($wrongEmail->fresh()->user_id);

        $this->actingAs($member)->post(route('member.tickets.claim'), ['code' => 'GR-TIDAKADA'])
            ->assertSessionHasErrors('code');

        $this->actingAs($member)->post(route('member.tickets.claim'), ['code' => 'GR-TAKEN2'])
            ->assertSessionHasErrors('code');
        $this->assertSame($other->id, $takenByOther->fresh()->user_id);

        $this->actingAs($member)->post(route('member.tickets.claim'), ['code' => ' gr-match2 '])
            ->assertRedirect(route('member.dashboard'))
            ->assertSessionHas('success');
        $this->assertSame($member->id, $matching->fresh()->user_id);

        $this->actingAs($member)->post(route('member.tickets.claim'), ['code' => 'GR-MATCH2'])
            ->assertRedirect(route('member.dashboard'))
            ->assertSessionHas('success');
        $this->assertSame($member->id, $matching->fresh()->user_id);
    }

    public function test_new_registration_links_to_logged_in_member_when_email_matches(): void
    {
        $member = User::factory()->create(['email' => 'raka@example.com']);
        $event = Event::factory()->create([
            'slug' => 'gelombang-run-10k',
            'categories' => ['5K', '10K'],
            'quota' => 20,
            'registration_open' => true,
            'status' => Event::STATUS_PUBLISHED,
            'starts_at' => now()->addDays(10),
        ]);

        $this->actingAs($member)->post(route('registrations.store', $event->slug), $this->registrationPayload([
            'email' => 'RAKA@example.com',
        ]))->assertRedirect();

        $linked = Registration::query()->where('email', 'raka@example.com')->sole();
        $this->assertSame($member->id, $linked->user_id);

        $this->actingAs($member)->post(route('registrations.store', $event->slug), $this->registrationPayload([
            'email' => 'teman@example.com',
        ]))->assertRedirect();

        $unlinked = Registration::query()->where('email', 'teman@example.com')->sole();
        $this->assertNull($unlinked->user_id);
    }

    public function test_dashboard_and_ticket_page_offer_gpx_for_active_registration_only(): void
    {
        $member = User::factory()->create();
        $event = Event::factory()->create([
            'title' => 'Gelombang Run 10K',
            'slug' => 'gelombang-run-10k',
            'gpx_disk' => 'local',
            'gpx_path' => 'gpx/rute-10k.gpx',
            'gpx_name' => 'rute-10k.gpx',
            'gpx_size' => 2048,
        ]);

        $active = Registration::factory()->for($event)->confirmed()->create([
            'user_id' => $member->id,
            'code' => 'GR-GPX234',
        ]);
        $cancelled = Registration::factory()->for($event)->cancelled()->create([
            'user_id' => $member->id,
            'code' => 'GR-BTL234',
        ]);

        $noGpxEvent = Event::factory()->create(['title' => 'Long Run Tanpa Rute', 'slug' => 'long-run-tanpa-rute']);
        Registration::factory()->for($noGpxEvent)->confirmed()->create([
            'user_id' => $member->id,
            'code' => 'GR-NOG234',
        ]);

        $this->actingAs($member)->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('Unduh rute GPX')
            ->assertSee(route('events.gpx', ['slug' => $event->slug, 'tiket' => $active->code]), false)
            ->assertSee('rute-10k.gpx')
            ->assertSee('Tiket dibatalkan, rute tidak bisa diunduh.')
            ->assertSee('Rute GPX belum tersedia untuk event ini.')
            ->assertDontSee(route('events.gpx', ['slug' => $event->slug, 'tiket' => $cancelled->code]), false);

        $this->actingAs($member)->get(route('registrations.ticket', $active->code))
            ->assertOk()
            ->assertSee('Unduh rute Gelombang Run 10K')
            ->assertSee(route('events.gpx', ['slug' => $event->slug, 'tiket' => $active->code]), false);

        $this->actingAs($member)->get(route('registrations.ticket', $cancelled->code))
            ->assertOk()
            ->assertDontSee('Unduh rute')
            ->assertDontSee(route('events.gpx', ['slug' => $event->slug, 'tiket' => $cancelled->code]), false);
    }

    public function test_event_page_prompts_guests_and_non_participants_for_gpx(): void
    {
        $event = Event::factory()->create([
            'title' => 'Gelombang Run 10K',
            'slug' => 'gelombang-run-10k',
            'gpx_disk' => 'local',
            'gpx_path' => 'gpx/rute-10k.gpx',
            'gpx_name' => 'rute-10k.gpx',
            'gpx_size' => 2048,
        ]);

        $this->get(route('events.show', $event->slug))
            ->assertOk()
            ->assertSee('Rute GPX')
            ->assertSee('rute-10k.gpx')
            ->assertSee('Masuk panel anggota')
            ->assertDontSee(route('events.gpx', $event->slug), false);

        $member = User::factory()->create();

        $this->actingAs($member)->get(route('events.show', $event->slug))
            ->assertOk()
            ->assertSee('Tautkan tiket di panel anggota')
            ->assertDontSee(route('events.gpx', $event->slug), false);

        Registration::factory()->for($event)->confirmed()->create(['user_id' => $member->id]);

        $this->actingAs($member)->get(route('events.show', $event->slug))
            ->assertOk()
            ->assertSee('Unduh rute GPX')
            ->assertSee(route('events.gpx', $event->slug), false);
    }
}
