<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MemberAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_member_login(): void
    {
        $this->get(route('member.dashboard'))->assertRedirect(route('member.login'));
        $this->get(route('member.profile.edit'))->assertRedirect(route('member.login'));
        $this->post(route('member.tickets.claim'))->assertRedirect(route('member.login'));
    }

    public function test_admin_is_redirected_away_from_member_pages(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('member.dashboard'))->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get(route('member.profile.edit'))->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get(route('member.login'))->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get(route('member.register'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_auth_pages_render_and_link_between_admin_and_member_login(): void
    {
        $this->get(route('member.login'))
            ->assertOk()
            ->assertSee('Masuk panel anggota')
            ->assertSee('Daftar sebagai anggota')
            ->assertSee(route('login'), false);

        $this->get(route('member.register'))
            ->assertOk()
            ->assertSee('Buat akun anggota')
            ->assertSee('Sudah punya akun?');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk pengelola')
            ->assertSee('Masuk ke panel anggota');
    }

    public function test_member_can_create_an_account_and_is_logged_in(): void
    {
        $response = $this->post(route('member.register.store'), [
            'name' => '  Raka Pratama  ',
            'email' => '  Raka.Pratama@Example.com ',
            'phone' => '+62 812-3456-7890',
            'city' => ' Bandung ',
            'password' => 'rahasia-panel',
            'password_confirmation' => 'rahasia-panel',
        ]);

        $user = User::query()->sole();

        $response->assertRedirect(route('member.dashboard'))->assertSessionHas('success');
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Raka Pratama', $user->name);
        $this->assertSame('raka.pratama@example.com', $user->email);
        $this->assertSame('081234567890', $user->phone);
        $this->assertSame('Bandung', $user->city);
        $this->assertFalse($user->is_admin);
        $this->assertTrue(Hash::check('rahasia-panel', $user->password));

        $this->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('Halo, Raka Pratama')
            ->assertSee('Belum ada tiket tertaut');
    }

    public function test_member_registration_validates_fields_and_optional_contact_data(): void
    {
        User::factory()->create(['email' => 'dipakai@example.com']);

        $this->from(route('member.register'))
            ->post(route('member.register.store'), [
                'name' => 'Al',
                'email' => 'DIPAKAI@example.com',
                'phone' => '12345',
                'city' => str_repeat('a', 61),
                'password' => 'rahasia-panel',
                'password_confirmation' => 'beda-panel',
            ])
            ->assertRedirect(route('member.register'))
            ->assertSessionHasErrors(['name', 'email', 'phone', 'city', 'password']);

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();

        $this->post(route('member.register.store'), [
            'name' => 'Raka Pratama',
            'email' => 'raka.baru@example.com',
            'password' => 'rahasia-panel',
            'password_confirmation' => 'rahasia-panel',
        ])->assertRedirect(route('member.dashboard'));

        $newUser = User::query()->where('email', 'raka.baru@example.com')->sole();
        $this->assertNull($newUser->phone);
        $this->assertNull($newUser->city);
        $this->assertFalse($newUser->is_admin);
    }

    public function test_member_can_login_then_logout_and_admin_credentials_are_rejected(): void
    {
        $member = User::factory()->create([
            'email' => 'raka@example.com',
            'password' => 'rahasia-panel',
        ]);
        User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'sandi-admin',
        ]);

        $this->from(route('member.login'))
            ->post(route('member.login.store'), [
                'email' => 'raka@example.com',
                'password' => 'salah-panel',
            ])
            ->assertRedirect(route('member.login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->from(route('member.login'))
            ->post(route('member.login.store'), [
                'email' => 'admin@example.com',
                'password' => 'sandi-admin',
            ])
            ->assertRedirect(route('member.login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('member.login.store'), [
            'email' => ' RAKA@example.com ',
            'password' => 'rahasia-panel',
            'remember' => '1',
        ])
            ->assertRedirect(route('member.dashboard'))
            ->assertSessionHas('success');
        $this->assertAuthenticatedAs($member);

        $this->post(route('member.logout'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('success');
        $this->assertGuest();
    }

    public function test_member_can_update_profile_and_password(): void
    {
        $member = User::factory()->create([
            'name' => 'Nama Lama',
            'email' => 'lama@example.com',
            'password' => 'sandi-lama-123',
        ]);
        $other = User::factory()->create(['email' => 'lain@example.com']);

        $this->actingAs($member)->get(route('member.profile.edit'))
            ->assertOk()
            ->assertSee('Profil & kata sandi')
            ->assertSee('Nama Lama');

        $this->actingAs($member)->put(route('member.profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'BARU@Example.com',
            'phone' => '0812 3456 7890',
            'city' => 'Cimahi',
        ])->assertRedirect(route('member.profile.edit'))->assertSessionHas('success');

        $member->refresh();
        $this->assertSame('Nama Baru', $member->name);
        $this->assertSame('baru@example.com', $member->email);
        $this->assertSame('081234567890', $member->phone);
        $this->assertSame('Cimahi', $member->city);
        $this->assertTrue(Hash::check('sandi-lama-123', $member->password));

        $this->actingAs($member)->from(route('member.profile.edit'))
            ->put(route('member.profile.update'), [
                'name' => 'Nama Baru',
                'email' => $other->email,
                'current_password' => 'sandi-lama-123',
                'password' => 'sandi-baru-456',
                'password_confirmation' => 'sandi-baru-456',
            ])
            ->assertRedirect(route('member.profile.edit'))
            ->assertSessionHasErrors('email');

        $this->actingAs($member)->from(route('member.profile.edit'))
            ->put(route('member.profile.update'), [
                'name' => 'Nama Baru',
                'email' => 'baru@example.com',
                'current_password' => 'keliru',
                'password' => 'sandi-baru-456',
                'password_confirmation' => 'sandi-baru-456',
            ])
            ->assertRedirect(route('member.profile.edit'))
            ->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('sandi-lama-123', $member->fresh()->password));

        $this->actingAs($member)->put(route('member.profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
            'phone' => '+62 812 3456 7890',
            'city' => 'Cimahi',
            'current_password' => 'sandi-lama-123',
            'password' => 'sandi-baru-456',
            'password_confirmation' => 'sandi-baru-456',
        ])->assertRedirect(route('member.profile.edit'))->assertSessionHas('success');

        $this->assertTrue(Hash::check('sandi-baru-456', $member->fresh()->password));
    }
}
