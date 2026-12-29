<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_keeps_existing_admin_password_untouched(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@gelombangrun.id',
            'password' => 'sandi-pilihan-123',
        ]);
        $oldHash = $admin->password;

        $this->artisan('db:seed')->assertSuccessful();
        $this->artisan('db:seed')->assertSuccessful();

        $admin->refresh();

        $this->assertSame($oldHash, $admin->password);
        $this->assertTrue(Hash::check('sandi-pilihan-123', $admin->password));
        $this->assertFalse(Hash::check('gelombang123', $admin->password));
        $this->assertSame(1, User::query()->where('is_admin', true)->count());
    }

    public function test_seeder_does_not_recreate_default_admin_when_admin_email_changed(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'pengelola@example.com',
            'password' => 'sandi-pilihan-123',
        ]);

        $this->artisan('db:seed')->assertSuccessful();

        $this->assertDatabaseMissing('users', ['email' => 'admin@gelombangrun.id']);
        $this->assertSame(1, User::query()->where('is_admin', true)->count());
        $this->assertSame($admin->id, User::query()->where('is_admin', true)->sole()->id);
    }

    public function test_seeder_creates_default_admin_when_none_exists(): void
    {
        $this->artisan('db:seed')->assertSuccessful();

        $admin = User::query()->where('email', 'admin@gelombangrun.id')->sole();

        $this->assertTrue($admin->is_admin);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue(Hash::check('gelombang123', $admin->password));
    }
}
