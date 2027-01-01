<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Raka Pratama',
            'email' => 'raka.pratama@example.com',
            'phone' => '+62 812-9876-5432',
            'gender' => 'Laki-laki',
            'birth_date' => '1995-05-12',
            'emergency_name' => 'Sari Pratama',
            'emergency_phone' => '0813 1111 2222',
            'jersey_size' => 'L',
            'category' => '10K',
            'notes' => 'Tidak ada catatan kesehatan.',
            'terms' => '1',
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function openEvent(array $overrides = []): Event
    {
        return Event::factory()->create(array_merge([
            'title' => 'Gelombang Run 10K',
            'slug' => 'gelombang-run-10k',
            'categories' => ['5K', '10K'],
            'quota' => 20,
            'price' => 75000,
            'registration_open' => true,
            'status' => Event::STATUS_PUBLISHED,
            'starts_at' => now()->addDays(10),
        ], $overrides));
    }

    public function test_registration_form_is_available_for_an_open_event(): void
    {
        $event = $this->openEvent();

        $this->get(route('registrations.create', $event->slug))
            ->assertOk()
            ->assertSee('Formulir pendaftaran')
            ->assertSee($event->title)
            ->assertSee('5K')
            ->assertSee('10K')
            ->assertSee('name="gender" required', false)
            ->assertSee('Pilih gender')
            ->assertSee('name="jersey_size" required', false)
            ->assertSee('Pilih ukuran jersey')
            ->assertDontSee('Belum tahu');
    }

    public function test_participant_can_register_and_receives_a_private_ticket(): void
    {
        $event = $this->openEvent();

        $response = $this->post(route('registrations.store', $event->slug), $this->validPayload());

        $registration = Registration::query()->sole();

        $response->assertRedirect(route('payment.show', $registration->code));

        $this->assertMatchesRegularExpression('/^GR-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{6}$/', $registration->code);
        $this->assertSame(Registration::STATUS_PENDING, $registration->status);
        $this->assertSame(Registration::PAYMENT_UNPAID, $registration->payment_status);
        $this->assertNull($registration->participant_number);
        $this->assertNull($registration->paid_at);
        $this->assertSame('raka.pratama@example.com', $registration->email);
        $this->assertSame('081298765432', $registration->phone);
        $this->assertSame('081311112222', $registration->emergency_phone);
        $this->assertSame('127.0.0.1', $registration->ip_address);
        $this->assertTrue($registration->event->is($event));

        $this->get(route('registrations.ticket', $registration->code))
            ->assertOk()
            ->assertSee($registration->code)
            ->assertSee('Raka Pratama')
            ->assertSee($event->title)
            ->assertSee('Lanjutkan pembayaran')
            ->assertDontSee('raka.pratama@example.com')
            ->assertDontSee('081298765432')
            ->assertDontSee('081311112222');
    }

    public function test_ticket_lookup_is_case_insensitive(): void
    {
        $registration = Registration::factory()->create(['code' => 'GR-ABC234']);

        $this->get('/tiket/gr-abc234')
            ->assertOk()
            ->assertSee('GR-ABC234');
    }

    public function test_same_email_cannot_register_twice_for_the_same_event(): void
    {
        $event = $this->openEvent();
        Registration::factory()->for($event)->create(['email' => 'raka.pratama@example.com']);

        $response = $this->from(route('registrations.create', $event->slug))
            ->post(route('registrations.store', $event->slug), $this->validPayload([
                'email' => 'RAKA.PRATAMA@example.com',
            ]));

        $response->assertRedirect(route('registrations.create', $event->slug));
        $response->assertSessionHasErrors('email');
        $this->assertSame(1, Registration::query()->where('event_id', $event->id)->count());
    }

    public function test_registration_is_rejected_when_quota_is_full(): void
    {
        $event = $this->openEvent(['quota' => 1]);
        Registration::factory()->for($event)->confirmed()->create();

        $this->get(route('registrations.create', $event->slug))
            ->assertRedirect(route('events.show', $event->slug))
            ->assertSessionHas('error');

        $response = $this->post(route('registrations.store', $event->slug), $this->validPayload());

        $response->assertSessionHasErrors('event');
        $this->assertSame(1, Registration::query()->where('event_id', $event->id)->count());
    }

    public function test_registration_is_rejected_when_closed_or_already_past(): void
    {
        $closed = $this->openEvent(['slug' => 'event-ditutup', 'registration_open' => false]);
        $past = $this->openEvent(['slug' => 'event-lewat', 'starts_at' => now()->subDay()]);

        $this->get(route('registrations.create', $closed->slug))
            ->assertRedirect(route('events.show', $closed->slug))
            ->assertSessionHas('error');

        $this->post(route('registrations.store', $closed->slug), $this->validPayload())
            ->assertSessionHasErrors('event');

        $this->get(route('registrations.create', $past->slug))
            ->assertRedirect(route('events.show', $past->slug))
            ->assertSessionHas('error');

        $this->post(route('registrations.store', $past->slug), $this->validPayload())
            ->assertSessionHasErrors('event');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_registration_requires_valid_fields_and_available_category(): void
    {
        $event = $this->openEvent();

        $this->from(route('registrations.create', $event->slug))
            ->post(route('registrations.store', $event->slug), $this->validPayload([
                'full_name' => 'Al',
                'email' => 'bukan-email',
                'phone' => '12345',
                'emergency_phone' => 'abc',
                'terms' => '0',
            ]))
            ->assertRedirect(route('registrations.create', $event->slug))
            ->assertSessionHasErrors(['full_name', 'email', 'phone', 'emergency_phone', 'terms']);

        $this->post(route('registrations.store', $event->slug), $this->validPayload([
            'category' => '21K',
        ]))->assertSessionHasErrors('category');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_draft_event_cannot_be_registered_and_unknown_ticket_returns_not_found(): void
    {
        $draft = Event::factory()->draft()->create(['slug' => 'event-draf']);

        $this->get(route('registrations.create', $draft->slug))->assertNotFound();
        $this->get(route('registrations.ticket', 'GR-TIDAKADA'))->assertNotFound();
    }
}
