<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccountTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create([
            'name' => 'Admin Lama',
            'email' => 'admin@example.com',
            'password' => 'password-lama-123',
        ]);
    }

    public function test_account_page_shows_current_admin_data(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.account.edit'))
            ->assertOk()
            ->assertSee('Akun pengelola')
            ->assertSee('Admin Lama')
            ->assertSee('admin@example.com');
    }

    public function test_admin_can_update_profile_without_changing_password(): void
    {
        $oldPasswordHash = $this->admin->password;

        $this->actingAs($this->admin)
            ->put(route('admin.account.update'), [
                'name' => 'Admin Baru',
                'email' => 'ADMIN.BARU@example.com',
            ])
            ->assertRedirect(route('admin.account.edit'))
            ->assertSessionHas('success', 'Profil akun berhasil diperbarui.');

        $this->admin->refresh();

        $this->assertSame('Admin Baru', $this->admin->name);
        $this->assertSame('admin.baru@example.com', $this->admin->email);
        $this->assertSame($oldPasswordHash, $this->admin->password);
        $this->assertTrue(Hash::check('password-lama-123', $this->admin->password));
    }

    public function test_admin_can_keep_same_email_when_updating_profile(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.account.update'), [
                'name' => 'Nama Saja Berubah',
                'email' => 'admin@example.com',
            ])
            ->assertRedirect(route('admin.account.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Nama Saja Berubah', $this->admin->refresh()->name);
    }

    public function test_changing_password_requires_the_correct_current_password(): void
    {
        $oldPasswordHash = $this->admin->password;

        $this->actingAs($this->admin)
            ->from(route('admin.account.edit'))
            ->put(route('admin.account.update'), [
                'name' => 'Admin Lama',
                'email' => 'admin@example.com',
                'current_password' => 'salah-total',
                'password' => 'password-baru-456',
                'password_confirmation' => 'password-baru-456',
            ])
            ->assertRedirect(route('admin.account.edit'))
            ->assertSessionHasErrors('current_password');

        $this->assertSame($oldPasswordHash, $this->admin->refresh()->password);

        $this->actingAs($this->admin)
            ->put(route('admin.account.update'), [
                'name' => 'Admin Lama',
                'email' => 'admin@example.com',
                'current_password' => 'password-lama-123',
                'password' => 'password-baru-456',
                'password_confirmation' => 'password-baru-456',
            ])
            ->assertRedirect(route('admin.account.edit'))
            ->assertSessionHas('success', 'Profil dan kata sandi berhasil diperbarui.');

        $this->admin->refresh();

        $this->assertNotSame($oldPasswordHash, $this->admin->password);
        $this->assertTrue(Hash::check('password-baru-456', $this->admin->password));
        $this->assertFalse(Hash::check('password-lama-123', $this->admin->password));
    }

    public function test_account_update_validates_name_email_and_password_fields(): void
    {
        User::factory()->create(['email' => 'sudah.dipakai@example.com']);

        $this->actingAs($this->admin)
            ->from(route('admin.account.edit'))
            ->put(route('admin.account.update'), [
                'name' => '',
                'email' => 'sudah.dipakai@example.com',
                'password' => 'pendek',
                'password_confirmation' => 'beda-lagi',
            ])
            ->assertRedirect(route('admin.account.edit'))
            ->assertSessionHasErrors([
                'name',
                'email',
                'current_password',
                'password',
            ]);

        $this->actingAs($this->admin)
            ->from(route('admin.account.edit'))
            ->put(route('admin.account.update'), [
                'name' => 'Admin Lama',
                'email' => 'bukan-email',
                'password' => 'password-baru-456',
                'password_confirmation' => 'password-baru-789',
                'current_password' => 'password-lama-123',
            ])
            ->assertRedirect(route('admin.account.edit'))
            ->assertSessionHasErrors(['email', 'password']);

        $this->admin->refresh();

        $this->assertSame('Admin Lama', $this->admin->name);
        $this->assertSame('admin@example.com', $this->admin->email);
        $this->assertTrue(Hash::check('password-lama-123', $this->admin->password));
    }
}
