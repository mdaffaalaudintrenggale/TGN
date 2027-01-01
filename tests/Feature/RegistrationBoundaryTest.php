<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class RegistrationBoundaryTest extends TestCase
{
    use RefreshDatabase;

    private int $emailSequence = 0;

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
            'quota' => 50,
            'price' => 75000,
            'registration_open' => true,
            'status' => Event::STATUS_PUBLISHED,
            'starts_at' => now()->addDays(10),
        ], $overrides));
    }

    private function nextEmail(): string
    {
        $this->emailSequence++;

        return 'peserta.boundary'.$this->emailSequence.'@example.com';
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function assertRegistrationAccepted(Event $event, array $overrides = []): void
    {
        $this->post(route('registrations.store', $event->slug), $this->registrationPayload(array_merge([
            'email' => $this->nextEmail(),
        ], $overrides)))->assertRedirect();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function assertRegistrationRejected(Event $event, string $field, array $overrides = []): void
    {
        $this->from(route('registrations.create', $event->slug))
            ->post(route('registrations.store', $event->slug), $this->registrationPayload(array_merge([
                'email' => $this->nextEmail(),
            ], $overrides)))
            ->assertRedirect(route('registrations.create', $event->slug))
            ->assertSessionHasErrors($field);
    }

    private function emailOfLength(int $length): string
    {
        $localPart = str_repeat('a', 64);
        $domainBeforeTld = $length - strlen($localPart) - 1 - 4;
        $firstLabel = 63;
        $secondLabel = $domainBeforeTld - $firstLabel - 1;

        return $localPart.'@'.str_repeat('b', $firstLabel).'.'.str_repeat('c', $secondLabel).'.com';
    }

    public function test_full_name_and_emergency_name_length_boundaries(): void
    {
        $event = $this->openEvent();

        $this->assertRegistrationRejected($event, 'full_name', ['full_name' => 'Al']);
        $this->assertRegistrationAccepted($event, ['full_name' => str_repeat('A', 3)]);
        $this->assertRegistrationAccepted($event, ['full_name' => str_repeat('A', 100)]);
        $this->assertRegistrationRejected($event, 'full_name', ['full_name' => str_repeat('A', 101)]);

        $this->assertRegistrationRejected($event, 'emergency_name', ['emergency_name' => 'Al']);
        $this->assertRegistrationAccepted($event, ['emergency_name' => str_repeat('B', 3)]);
        $this->assertRegistrationAccepted($event, ['emergency_name' => str_repeat('B', 100)]);
        $this->assertRegistrationRejected($event, 'emergency_name', ['emergency_name' => str_repeat('B', 101)]);

        $this->assertDatabaseCount('registrations', 4);
    }

    public function test_phone_length_boundaries_for_runner_and_emergency_contact(): void
    {
        $event = $this->openEvent();

        foreach (['phone', 'emergency_phone'] as $field) {
            $this->assertRegistrationRejected($event, $field, [$field => '08123456']);
            $this->assertRegistrationAccepted($event, [$field => '081234567']);
            $this->assertRegistrationAccepted($event, [$field => '08123456789012']);
            $this->assertRegistrationRejected($event, $field, [$field => '081234567890123']);
        }

        $this->assertDatabaseCount('registrations', 4);
        $this->assertSame(1, Registration::query()->where('phone', '081234567')->count());
        $this->assertSame(1, Registration::query()->where('phone', '08123456789012')->count());
        $this->assertSame(1, Registration::query()->where('emergency_phone', '081234567')->count());
        $this->assertSame(1, Registration::query()->where('emergency_phone', '08123456789012')->count());
    }

    public function test_plus62_phone_normalization_is_accepted_at_upper_boundary(): void
    {
        $event = $this->openEvent();

        $this->assertRegistrationAccepted($event, [
            'phone' => '+62 812-3456-7890',
            'emergency_phone' => '6281234567890',
        ]);

        $registration = Registration::query()->sole();

        $this->assertSame('081234567890', $registration->phone);
        $this->assertSame('081234567890', $registration->emergency_phone);
    }

    public function test_birth_date_boundary_must_be_strictly_before_today(): void
    {
        $event = $this->openEvent();

        $this->assertRegistrationRejected($event, 'birth_date', ['birth_date' => now()->toDateString()]);
        $this->assertRegistrationRejected($event, 'birth_date', ['birth_date' => now()->addDay()->toDateString()]);
        $this->assertRegistrationAccepted($event, ['birth_date' => now()->subDay()->toDateString()]);

        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_notes_length_boundary(): void
    {
        $event = $this->openEvent();

        $this->assertRegistrationAccepted($event, ['notes' => str_repeat('n', 500)]);
        $this->assertRegistrationRejected($event, 'notes', ['notes' => str_repeat('n', 501)]);

        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_email_length_boundary(): void
    {
        $event = $this->openEvent();

        $validEmail = $this->emailOfLength(150);
        $invalidEmail = $this->emailOfLength(151);

        $this->assertSame(150, strlen($validEmail));
        $this->assertSame(151, strlen($invalidEmail));

        $this->assertRegistrationAccepted($event, ['email' => $validEmail]);
        $this->assertRegistrationRejected($event, 'email', ['email' => $invalidEmail]);

        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_category_length_and_availability_boundary(): void
    {
        $fiftyCharacters = str_repeat('K', 50);
        $sixtyCharacters = str_repeat('K', 51);
        $event = $this->openEvent([
            'categories' => [$fiftyCharacters, $sixtyCharacters],
        ]);

        $this->assertRegistrationAccepted($event, ['category' => $fiftyCharacters]);
        $this->assertRegistrationRejected($event, 'category', ['category' => $sixtyCharacters]);
    }

    public function test_required_enum_values_accept_known_options_and_reject_others(): void
    {
        $event = $this->openEvent();

        foreach (['S', 'M', 'L', 'XL', 'XXL', '3XL'] as $size) {
            $this->assertRegistrationAccepted($event, ['jersey_size' => $size]);
        }

        foreach (['Perempuan', 'Laki-laki'] as $gender) {
            $this->assertRegistrationAccepted($event, ['gender' => $gender]);
        }

        $this->assertRegistrationRejected($event, 'jersey_size', ['jersey_size' => '']);
        $this->assertRegistrationRejected($event, 'jersey_size', ['jersey_size' => '4XL']);
        $this->assertRegistrationRejected($event, 'gender', ['gender' => '']);
        $this->assertRegistrationRejected($event, 'gender', ['gender' => 'lainnya']);
    }

    public function test_terms_accepted_values_boundary(): void
    {
        $event = $this->openEvent();

        $this->assertRegistrationAccepted($event, ['terms' => '1']);
        $this->assertRegistrationAccepted($event, ['terms' => 'true']);
        $this->assertRegistrationRejected($event, 'terms', ['terms' => '0']);
        $this->assertRegistrationRejected($event, 'terms', ['terms' => '']);
    }

    public function test_quota_boundary_accepts_last_seat_and_rejects_the_next_participant(): void
    {
        $event = $this->openEvent(['quota' => 1]);

        $this->assertRegistrationAccepted($event);

        $this->assertRegistrationRejected($event, 'event');

        $this->assertDatabaseCount('registrations', 1);
        $this->assertSame(0, $event->fresh()->remainingSeats());
        $this->assertTrue($event->fresh()->isFull());
    }

    public function test_cancelled_registration_does_not_consume_quota_boundary(): void
    {
        $event = $this->openEvent(['quota' => 1]);
        Registration::factory()->for($event)->cancelled()->create();

        $this->assertRegistrationAccepted($event);
        $this->assertRegistrationRejected($event, 'event');

        $this->assertSame(2, Registration::query()->where('event_id', $event->id)->count());
        $this->assertSame(1, $event->fresh()->activeRegistrations()->count());
    }

    public function test_member_registration_field_boundaries(): void
    {
        $acceptedPayload = fn (array $overrides = []): array => array_merge([
            'name' => 'Raka Pratama',
            'email' => $this->nextEmail(),
            'phone' => '081234567890',
            'city' => 'Bandung',
            'password' => 'rahasia-panel',
            'password_confirmation' => 'rahasia-panel',
        ], $overrides);

        $assertAccepted = function (array $overrides) use ($acceptedPayload): void {
            $this->post(route('member.register.store'), $acceptedPayload($overrides))->assertRedirect(route('member.dashboard'));
            auth()->logout();
        };

        $assertRejected = function (string $field, array $overrides) use ($acceptedPayload): void {
            $this->from(route('member.register'))
                ->post(route('member.register.store'), $acceptedPayload($overrides))
                ->assertRedirect(route('member.register'))
                ->assertSessionHasErrors($field);
        };

        $assertRejected('name', ['name' => 'Al']);
        $assertAccepted(['name' => str_repeat('N', 3)]);
        $assertAccepted(['name' => str_repeat('N', 80)]);
        $assertRejected('name', ['name' => str_repeat('N', 81)]);

        $assertRejected('password', ['password' => '1234567', 'password_confirmation' => '1234567']);
        $assertAccepted(['password' => '12345678', 'password_confirmation' => '12345678']);

        $assertAccepted(['city' => str_repeat('C', 60)]);
        $assertRejected('city', ['city' => str_repeat('C', 61)]);

        $assertRejected('phone', ['phone' => '08123456']);
        $assertAccepted(['phone' => '081234567']);
        $assertAccepted(['phone' => '08123456789012']);
        $assertRejected('phone', ['phone' => '081234567890123']);

        $this->assertSame(6, User::query()->where('is_admin', false)->count());
    }
}
