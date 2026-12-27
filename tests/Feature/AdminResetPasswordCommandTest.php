<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminResetPasswordCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_resets_the_password_of_an_admin(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'sandi-lama-123',
        ]);

        $this->artisan('admin:reset-password', [
            'email' => 'ADMIN@example.com',
            '--password' => 'sandi-baru-123',
        ])
            ->expectsConfirmation('Reset kata sandi untuk admin@example.com?', 'yes')
            ->expectsOutput('Kata sandi admin admin@example.com berhasil direset.')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('sandi-baru-123', $admin->refresh()->password));
    }

    public function test_command_rejects_unknown_or_non_admin_accounts(): void
    {
        User::factory()->create(['email' => 'anggota@example.com']);

        $this->artisan('admin:reset-password', [
            'email' => 'anggota@example.com',
            '--password' => 'sandi-baru-123',
        ])
            ->expectsOutput('Akun admin dengan email tersebut tidak ditemukan.')
            ->assertExitCode(1);

        $this->artisan('admin:reset-password', [
            'email' => 'tidak-ada@example.com',
            '--password' => 'sandi-baru-123',
        ])
            ->expectsOutput('Akun admin dengan email tersebut tidak ditemukan.')
            ->assertExitCode(1);
    }

    public function test_command_requires_a_password_of_at_least_eight_characters(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'sandi-lama-123',
        ]);

        $this->artisan('admin:reset-password', [
            'email' => 'admin@example.com',
            '--password' => 'pendek',
        ])
            ->expectsOutput('Kata sandi baru minimal 8 karakter.')
            ->assertExitCode(1);

        $this->assertTrue(Hash::check('sandi-lama-123', $admin->refresh()->password));
    }
}
