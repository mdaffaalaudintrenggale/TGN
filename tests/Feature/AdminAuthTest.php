<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_admin_pages(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.event.index'))->assertRedirect(route('login'));
        $this->get(route('admin.content.edit'))->assertRedirect(route('login'));
    }

    public function test_regular_users_cannot_open_admin_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.registrations.index'))->assertForbidden();
    }

    public function test_login_page_renders(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk pengelola')
            ->assertSee('Gelombang Run')
            ->assertDontSee('Akun demo')
            ->assertDontSee('gelombang123')
            ->assertDontSee('admin@gelombangrun.id');
    }

    public function test_admin_can_login_and_see_the_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'gelombang123',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'ADMIN@example.com',
            'password' => 'gelombang123',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan hari ini');
    }

    public function test_non_admin_or_wrong_password_cannot_login(): void
    {
        $regular = User::factory()->create([
            'email' => 'pelari@example.com',
            'password' => 'gelombang123',
        ]);
        $admin = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'gelombang123',
        ]);

        $this->post(route('login.store'), [
            'email' => $regular->email,
            'password' => 'gelombang123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'kata-sandi-salah',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_logout(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('logout'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('success');

        $this->assertGuest();
    }

    public function test_logout_notification_is_dismissible_on_the_homepage(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('logout'));
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-flash', false)
            ->assertSee('data-flash-dismiss', false)
            ->assertSee('data-flash-autohide="6000"', false);

        $this->assertStringContainsString('[data-flash-dismiss]', file_get_contents(public_path('js/site.js')));
    }
}
