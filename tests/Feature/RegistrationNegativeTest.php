<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class RegistrationNegativeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function registrationPayload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Raka Pratama',
            'email' => 'raka.pratama@example.com',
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

    private function openEvent(array $overrides = []): Event
    {
        return Event::factory()->create(array_merge([
            'slug' => 'gelombang-run-10k',
            'categories' => ['5K', '10K'],
            'quota' => 20,
            'price' => 75000,
            'registration_open' => true,
            'status' => Event::STATUS_PUBLISHED,
            'starts_at' => now()->addDays(10),
        ], $overrides));
    }

    public function test_empty_event_registration_form_is_rejected_with_required_errors(): void
    {
        $event = $this->openEvent();

        $this->from(route('registrations.create', $event->slug))
            ->post(route('registrations.store', $event->slug), [])
            ->assertRedirect(route('registrations.create', $event->slug))
            ->assertSessionHasErrors([
                'full_name',
                'email',
                'phone',
                'gender',
                'emergency_name',
                'emergency_phone',
                'jersey_size',
                'category',
                'terms',
            ]);

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_invalid_event_registration_formats_are_rejected(): void
    {
        $event = $this->openEvent();

        $invalidCases = [
            'email' => ['email' => 'bukan-email'],
            'email domain' => ['email' => 'nama@'],
            'phone letters' => ['phone' => 'abcdefghij'],
            'phone short' => ['phone' => '0812345'],
            'phone wrong prefix' => ['phone' => '0712345678'],
            'phone plus62 malformed' => ['phone' => '+62 0812'],
            'emergency phone short' => ['emergency_phone' => '0812345'],
            'emergency phone letters' => ['emergency_phone' => 'nomor-darurat'],
            'gender empty' => ['gender' => ''],
            'gender invalid' => ['gender' => 'Lainnya'],
            'jersey empty' => ['jersey_size' => ''],
            'jersey invalid' => ['jersey_size' => 'XXXXL'],
            'birth date today' => ['birth_date' => now()->toDateString()],
            'birth date future' => ['birth_date' => now()->addDay()->toDateString()],
            'birth date invalid' => ['birth_date' => 'bukan-tanggal'],
            'category unavailable' => ['category' => '21K'],
            'terms unchecked' => ['terms' => '0'],
            'notes too long' => ['notes' => str_repeat('a', 501)],
        ];

        foreach ($invalidCases as $label => $overrides) {
            $errorField = (string) array_key_first($overrides);

            $this->from(route('registrations.create', $event->slug))
                ->post(route('registrations.store', $event->slug), $this->registrationPayload($overrides))
                ->assertRedirect(route('registrations.create', $event->slug))
                ->assertSessionHasErrors($errorField);

            $this->assertDatabaseCount('registrations', 0);
        }
    }

    public function test_whitespace_only_names_and_emails_are_rejected(): void
    {
        $event = $this->openEvent();

        $this->from(route('registrations.create', $event->slug))
            ->post(route('registrations.store', $event->slug), $this->registrationPayload([
                'full_name' => '   ',
                'emergency_name' => '   ',
                'email' => '   ',
            ]))
            ->assertRedirect(route('registrations.create', $event->slug))
            ->assertSessionHasErrors(['full_name', 'emergency_name', 'email']);

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_duplicate_email_with_different_casing_and_spaces_is_rejected(): void
    {
        $event = $this->openEvent();

        Registration::factory()->for($event)->create([
            'email' => 'raka.pratama@example.com',
        ]);

        $this->from(route('registrations.create', $event->slug))
            ->post(route('registrations.store', $event->slug), $this->registrationPayload([
                'email' => '  RAKA.PRATAMA@Example.com  ',
            ]))
            ->assertRedirect(route('registrations.create', $event->slug))
            ->assertSessionHasErrors('email');

        $this->assertSame(1, Registration::query()->where('event_id', $event->id)->count());
    }

    public function test_registration_is_rejected_for_closed_past_full_and_draft_events(): void
    {
        $closed = $this->openEvent(['slug' => 'event-ditutup', 'registration_open' => false]);
        $past = $this->openEvent(['slug' => 'event-lewat', 'starts_at' => now()->subMinute()]);
        $full = $this->openEvent(['slug' => 'event-penuh', 'quota' => 1]);
        $draft = Event::factory()->draft()->create(['slug' => 'event-draf']);
        Registration::factory()->for($full)->confirmed()->create();

        foreach ([$closed, $past, $full] as $event) {
            $this->get(route('registrations.create', $event->slug))
                ->assertRedirect(route('events.show', $event->slug))
                ->assertSessionHas('error');

            $this->post(route('registrations.store', $event->slug), $this->registrationPayload())
                ->assertSessionHasErrors('event');
        }

        $this->get(route('registrations.create', $draft->slug))->assertNotFound();
        $this->post(route('registrations.store', $draft->slug), $this->registrationPayload())->assertNotFound();

        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_malicious_registration_input_is_stored_and_rendered_safely(): void
    {
        $event = $this->openEvent();

        $payload = $this->registrationPayload([
            'full_name' => '<script>alert("xss")</script>',
            'emergency_name' => '<b>Darurat</b>',
            'notes' => "'); DROP TABLE registrations;-- <img src=x onerror=alert(1)>",
        ]);

        $response = $this->post(route('registrations.store', $event->slug), $payload);
        $registration = Registration::query()->sole();

        $response->assertRedirect(route('payment.show', $registration->code));
        $this->assertDatabaseHas('registrations', ['id' => $registration->id]);
        $this->assertSame('<script>alert("xss")</script>', $registration->full_name);

        $ticket = $this->get(route('registrations.ticket', $registration->code))->assertOk();
        $ticket->assertDontSee('<script>alert("xss")</script>', false);
        $ticket->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('admin.registrations.index'))
            ->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    public function test_unknown_or_malformed_ticket_codes_return_not_found(): void
    {
        $this->get(route('registrations.ticket', 'GR-TIDAKADA'))->assertNotFound();
        $this->get(route('registrations.ticket', 'bukan-kode'))->assertNotFound();
        $this->get(route('registrations.ticket', "' OR 1=1 --"))->assertNotFound();
    }

    public function test_registration_endpoint_rejects_unsupported_http_methods(): void
    {
        $event = $this->openEvent();

        $this->put(route('registrations.store', $event->slug), $this->registrationPayload())->assertStatus(405);
        $this->delete(route('registrations.store', $event->slug))->assertStatus(405);
        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_member_registration_form_rejects_invalid_and_duplicate_data(): void
    {
        User::factory()->create(['email' => 'dipakai@example.com']);

        $this->from(route('member.register'))
            ->post(route('member.register.store'), [])
            ->assertRedirect(route('member.register'))
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $invalidCases = [
            'invalid email' => ['email' => 'bukan-email'],
            'duplicate email' => ['email' => 'DIPAKAI@example.com'],
            'invalid phone' => ['phone' => '12345'],
            'phone wrong prefix' => ['phone' => '0712345678'],
            'city too long' => ['city' => str_repeat('a', 61)],
            'password too short' => ['password' => 'pendek', 'password_confirmation' => 'pendek'],
            'password mismatch' => ['password' => 'rahasia-panel', 'password_confirmation' => 'beda-panel'],
        ];

        foreach ($invalidCases as $overrides) {
            $payload = array_merge([
                'name' => 'Raka Pratama',
                'email' => 'raka.baru@example.com',
                'phone' => '081234567890',
                'city' => 'Bandung',
                'password' => 'rahasia-panel',
                'password_confirmation' => 'rahasia-panel',
            ], $overrides);

            $this->from(route('member.register'))
                ->post(route('member.register.store'), $payload)
                ->assertRedirect(route('member.register'))
                ->assertSessionHasErrors();
        }

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }
}
