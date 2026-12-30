<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\GalleryPhoto;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $hasExistingContent = Setting::query()->whereKey(SiteSettings::KEY)->exists()
            || Event::query()->exists()
            || GalleryPhoto::query()->exists()
            || Registration::query()->exists();

        if (User::query()->where('is_admin', true)->doesntExist()) {
            User::query()->firstOrCreate(
                ['email' => 'admin@gelombangrun.id'],
                [
                    'name' => 'Admin Gelombang Run',
                    'password' => Hash::make('gelombang123'),
                    'is_admin' => true,
                    'email_verified_at' => now(),
                ]
            );
        }

        $this->call(SettingSeeder::class);

        if (! $hasExistingContent) {
            $this->call([
                EventSeeder::class,
                GalleryPhotoSeeder::class,
                RegistrationSeeder::class,
            ]);
        }
    }
}
