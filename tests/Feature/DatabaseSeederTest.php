<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\GalleryPhoto;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\User;
use App\Support\SiteSettings;
use Database\Seeders\EventSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_default_content_on_a_fresh_install(): void
    {
        $this->artisan('db:seed')->assertSuccessful();

        $this->assertSame(10, Event::query()->count());
        $this->assertSame(20, GalleryPhoto::query()->count());
        $this->assertGreaterThan(0, Registration::query()->count());
        $this->assertSame('Gelombang Run', SiteSettings::all()['brand']['site_name']);
    }

    public function test_seeder_preserves_saved_content_and_never_overwrites_it(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'pengelola@example.com',
            'password' => 'sandi-pilihan-123',
        ]);

        Setting::write(SiteSettings::KEY, [
            'brand' => ['site_name' => 'Nama Pilihan Admin'],
        ]);

        $event = Event::factory()->create([
            'title' => 'Event Pilihan Admin',
            'slug' => 'event-pilihan-admin',
            'quota' => 77,
        ]);

        $photo = GalleryPhoto::factory()->create([
            'title' => 'Foto Pilihan Admin',
            'photographer' => 'Fotografer Pilihan',
        ]);

        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'full_name' => 'Peserta Pilihan Admin',
        ]);

        $this->artisan('db:seed')->assertSuccessful();
        $this->artisan('db:seed')->assertSuccessful();

        $this->assertSame('Nama Pilihan Admin', SiteSettings::all()['brand']['site_name']);
        $this->assertSame(1, Event::query()->count());
        $this->assertSame(1, GalleryPhoto::query()->count());
        $this->assertSame(1, Registration::query()->count());
        $this->assertSame(77, $event->fresh()->quota);
        $this->assertSame('Fotografer Pilihan', $photo->fresh()->photographer);
        $this->assertSame('Peserta Pilihan Admin', $registration->fresh()->full_name);
        $this->assertSame($admin->id, User::query()->where('is_admin', true)->sole()->id);
    }

    public function test_direct_event_seeder_does_not_overwrite_existing_events(): void
    {
        $event = Event::factory()->create([
            'title' => 'Event Manual',
            'slug' => 'gelombang-run-10k',
        ]);

        $this->seed(EventSeeder::class);

        $this->assertSame(1, Event::query()->count());
        $this->assertSame('Event Manual', $event->fresh()->title);
    }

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
