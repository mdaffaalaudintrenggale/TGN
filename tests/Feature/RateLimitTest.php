<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_registration_allows_ten_requests_per_minute_then_returns_429(): void
    {
        $event = $this->openEvent();

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $response = $this->post(route('registrations.store', $event->slug), $this->registrationPayload([
                'email' => 'peserta'.$attempt.'@example.com',
            ]));

            $response->assertRedirect();
            $response->assertHeader('X-RateLimit-Limit', '10');
            $response->assertHeader('X-RateLimit-Remaining', (string) (10 - $attempt));
        }

        $this->assertDatabaseCount('registrations', 10);

        $throttled = $this->post(route('registrations.store', $event->slug), $this->registrationPayload([
            'email' => 'peserta11@example.com',
        ]));

        $throttled->assertStatus(429);
        $throttled->assertHeader('Retry-After');
        $throttled->assertSee('Terlalu banyak percobaan');
        $throttled->assertSee('Silakan coba lagi dalam');
        $this->assertSame(10, Registration::query()->count());
    }

    public function test_registration_rate_limit_returns_json_when_requested(): void
    {
        $event = $this->openEvent();

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->post(route('registrations.store', $event->slug), []);
        }

        $this->postJson(route('registrations.store', $event->slug), [])
            ->assertStatus(429)
            ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'Terlalu banyak percobaan'))
            ->assertHeader('Retry-After');
    }

    public function test_registration_throttle_window_resets_after_one_minute(): void
    {
        $event = $this->openEvent();

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->post(route('registrations.store', $event->slug), $this->registrationPayload([
                'email' => 'peserta'.$attempt.'@example.com',
            ]))->assertRedirect();
        }

        $this->post(route('registrations.store', $event->slug), $this->registrationPayload([
            'email' => 'peserta11@example.com',
        ]))->assertStatus(429);

        $this->travel(61)->seconds();

        $this->post(route('registrations.store', $event->slug), $this->registrationPayload([
            'email' => 'peserta11@example.com',
        ]))->assertRedirect();

        $this->assertDatabaseHas('registrations', ['email' => 'peserta11@example.com']);
    }

    public function test_admin_login_is_limited_to_eight_attempts_per_minute(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'gelombang123',
        ]);

        for ($attempt = 1; $attempt <= 8; $attempt++) {
            $this->from(route('login'))
                ->post(route('login.store'), [
                    'email' => 'admin@example.com',
                    'password' => 'salah-'.$attempt,
                ])
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors('email');
        }

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'admin@example.com',
                'password' => 'gelombang123',
            ])
            ->assertStatus(429)
            ->assertSee('Terlalu banyak percobaan');

        $this->assertGuest();

        $this->travel(61)->seconds();

        $this->post(route('login.store'), [
            'email' => 'admin@example.com',
            'password' => 'gelombang123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_member_login_is_limited_to_eight_attempts_per_minute(): void
    {
        User::factory()->create([
            'email' => 'pelari@example.com',
            'password' => 'rahasia-panel',
        ]);

        for ($attempt = 1; $attempt <= 8; $attempt++) {
            $this->from(route('member.login'))
                ->post(route('member.login.store'), [
                    'email' => 'pelari@example.com',
                    'password' => 'salah-'.$attempt,
                ])
                ->assertRedirect(route('member.login'))
                ->assertSessionHasErrors('email');
        }

        $this->post(route('member.login.store'), [
            'email' => 'pelari@example.com',
            'password' => 'rahasia-panel',
        ])
            ->assertStatus(429)
            ->assertSee('Terlalu banyak percobaan');

        $this->assertGuest();
    }

    public function test_member_registration_is_limited_to_six_attempts_per_minute(): void
    {
        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->from(route('member.register'))
                ->post(route('member.register.store'), [
                    'name' => 'Al',
                    'email' => 'bukan-email-'.$attempt,
                    'password' => 'pendek',
                    'password_confirmation' => 'beda',
                ])
                ->assertRedirect(route('member.register'))
                ->assertSessionHasErrors();
        }

        $this->from(route('member.register'))
            ->post(route('member.register.store'), [
                'name' => 'Raka Pratama',
                'email' => 'raka@example.com',
                'password' => 'rahasia-panel',
                'password_confirmation' => 'rahasia-panel',
            ])
            ->assertStatus(429)
            ->assertSee('Terlalu banyak percobaan');

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_ticket_claim_is_limited_to_ten_attempts_per_minute_per_member(): void
    {
        $member = User::factory()->create();

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->actingAs($member)
                ->from(route('member.dashboard'))
                ->post(route('member.tickets.claim'), ['code' => 'GR-SALAH'.$attempt])
                ->assertRedirect(route('member.dashboard'))
                ->assertSessionHasErrors('code');
        }

        $this->actingAs($member)
            ->post(route('member.tickets.claim'), ['code' => 'GR-SALAH'])
            ->assertStatus(429)
            ->assertSee('Terlalu banyak percobaan');

        $this->travel(61)->seconds();

        $this->actingAs($member)
            ->from(route('member.dashboard'))
            ->post(route('member.tickets.claim'), ['code' => 'GR-SALAH'])
            ->assertRedirect(route('member.dashboard'))
            ->assertSessionHasErrors('code');
    }

    public function test_rate_limits_on_different_endpoints_do_not_block_public_pages(): void
    {
        $event = $this->openEvent();

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->post(route('registrations.store', $event->slug), []);
        }

        $this->post(route('registrations.store', $event->slug), [])->assertStatus(429);

        $this->get(route('home'))->assertOk();
        $this->get(route('events.index'))->assertOk();
        $this->get(route('registrations.create', $event->slug))->assertOk();
        $this->get(route('login'))->assertOk();
    }
}
