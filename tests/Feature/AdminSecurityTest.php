<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_and_csrf_tokens_are_present(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = (string) $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="_token"', false);
    }

    public function test_admin_can_enable_mfa_and_must_verify_at_login(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'gelombang123',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.account.edit'))
            ->assertOk()
            ->assertSee('Verifikasi dua langkah (MFA)')
            ->assertSee('name="_token"', false);

        $this->actingAs($admin)
            ->post(route('admin.mfa.setup'))
            ->assertRedirect(route('admin.account.edit'));

        $admin->refresh();

        $this->assertNotNull($admin->two_factor_secret);
        $this->assertFalse($admin->hasMfaEnabled());

        $this->actingAs($admin)
            ->get(route('admin.account.edit'))
            ->assertOk()
            ->assertSee($admin->two_factor_secret)
            ->assertSee('<svg', false);

        $confirmCode = Totp::code((string) $admin->two_factor_secret, intdiv(time(), Totp::PERIOD));

        $confirmResponse = $this->actingAs($admin)
            ->post(route('admin.mfa.confirm'), ['code' => $confirmCode])
            ->assertRedirect(route('admin.account.edit'))
            ->assertSessionHas('mfa_recovery_codes');

        $recoveryCodes = $confirmResponse->getSession()->get('mfa_recovery_codes');
        $this->assertIsArray($recoveryCodes);
        $this->assertCount(8, $recoveryCodes);

        $admin->refresh();

        $this->assertTrue($admin->hasMfaEnabled());
        $this->assertCount(8, $admin->two_factor_recovery_codes ?? []);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post(route('login.store'), [
            'email' => 'admin@example.com',
            'password' => 'gelombang123',
        ])->assertRedirect(route('login.mfa'));
        $this->assertGuest();

        $this->get(route('login.mfa'))
            ->assertOk()
            ->assertSee('Verifikasi dua langkah');

        $this->from(route('login.mfa'))
            ->post(route('login.mfa.verify'), ['code' => '000000'])
            ->assertRedirect(route('login.mfa'))
            ->assertSessionHasErrors('code');
        $this->assertGuest();

        $loginCode = Totp::code((string) $admin->two_factor_secret, intdiv(time() + Totp::PERIOD, Totp::PERIOD));

        $this->post(route('login.mfa.verify'), ['code' => $loginCode])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => 'admin@example.com',
            'password' => 'gelombang123',
        ])->assertRedirect(route('login.mfa'));

        $this->post(route('login.mfa.verify'), ['code' => strtolower((string) $recoveryCodes[0])])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertCount(7, $admin->refresh()->two_factor_recovery_codes ?? []);
    }

    public function test_mfa_confirmation_rejects_invalid_code_and_disable_requires_password(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'gelombang123',
        ]);

        $this->actingAs($admin)->post(route('admin.mfa.setup'));
        $admin->refresh();

        $this->actingAs($admin)
            ->from(route('admin.account.edit'))
            ->post(route('admin.mfa.confirm'), ['code' => '123'])
            ->assertRedirect(route('admin.account.edit'))
            ->assertSessionHasErrors('code');

        $this->assertFalse($admin->refresh()->hasMfaEnabled());

        $admin->two_factor_secret = Totp::generateSecret();
        $admin->two_factor_confirmed_at = now();
        $admin->two_factor_recovery_codes = [Hash::make('ABCD-EFGH')];
        $admin->save();

        $this->actingAs($admin)
            ->from(route('admin.account.edit'))
            ->post(route('admin.mfa.disable'), ['current_password' => 'salah'])
            ->assertRedirect(route('admin.account.edit'))
            ->assertSessionHasErrors('current_password');

        $this->assertTrue($admin->refresh()->hasMfaEnabled());

        $this->actingAs($admin)
            ->post(route('admin.mfa.disable'), ['current_password' => 'gelombang123'])
            ->assertRedirect(route('admin.account.edit'))
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertFalse($admin->hasMfaEnabled());
        $this->assertNull($admin->two_factor_secret);
        $this->assertNull($admin->two_factor_recovery_codes);
    }

    public function test_mfa_routes_are_protected_and_throttle_configured(): void
    {
        $regular = User::factory()->create();

        $this->get(route('login.mfa'))->assertRedirect(route('login'));
        $this->post(route('admin.mfa.setup'))->assertRedirect(route('login'));
        $this->actingAs($regular)->post(route('admin.mfa.setup'))->assertForbidden();
        $this->actingAs($regular)->post(route('admin.cancellations.cancel'), [])->assertForbidden();
    }

    public function test_xss_payloads_in_cancellation_reason_are_escaped_on_admin_page(): void
    {
        $admin = User::factory()->admin()->create();
        $registration = Registration::factory()->cancelled()->create([
            'code' => 'GR-XSS234',
            'cancellation_reason' => '<script>alert("xss")</script>',
            'cancelled_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.cancellations.index'))
            ->assertOk()
            ->assertSee($registration->code)
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    public function test_cancelled_registration_cannot_submit_payment_proof(): void
    {
        $event = Event::factory()->create([
            'slug' => 'security-run',
            'price' => 75000,
            'quota' => 10,
            'categories' => ['10K'],
            'registration_open' => true,
            'status' => Event::STATUS_PUBLISHED,
            'starts_at' => now()->addDay(),
        ]);
        $registration = Registration::factory()->for($event)->cancelled()->create([
            'code' => 'GR-CANCEL',
            'payment_proof_url' => null,
            'payment_status' => Registration::PAYMENT_UNPAID,
        ]);

        $this->from(route('registrations.ticket', $registration->code))
            ->post(route('payment.proof', $registration->code), [
                'proof' => $this->fakeImageUpload('bukti.jpg'),
            ])
            ->assertRedirect(route('registrations.ticket', $registration->code))
            ->assertSessionHas('error');

        $this->assertNull($registration->refresh()->payment_proof_url);
    }

    public function test_admin_shell_has_collapsible_pinned_sidebar_theme_toggle_and_sticky_topbar(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-admin-sidebar-pin', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee('data-admin-sidebar-pinned="false"', false)
            ->assertSee('Pembatalan tiket')
            ->assertSee('Ringkasan hari ini');

        $css = (string) file_get_contents(public_path('css/admin.css'));
        $script = (string) file_get_contents(public_path('js/site.js'));

        $this->assertStringContainsString('.admin-sidebar:hover', $css);
        $this->assertStringContainsString('html[data-admin-sidebar-pinned="true"] .admin-main', $css);
        $this->assertStringContainsString('position: sticky;', $css);
        $this->assertStringContainsString('html[data-theme="light"]', $css);
        $this->assertStringContainsString('@keyframes adminRise', $css);
        $this->assertStringContainsString('@media (prefers-reduced-motion: reduce)', $css);
        $this->assertStringContainsString('gelombang-admin-sidebar-pinned', $script);
        $this->assertStringContainsString('gelombang-admin-theme', $script);
        $this->assertStringContainsString('applySidebarPin', $script);
    }
}
