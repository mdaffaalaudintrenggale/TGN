<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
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

        $this->call([
            SettingSeeder::class,
            EventSeeder::class,
            GalleryPhotoSeeder::class,
            RegistrationSeeder::class,
        ]);
    }
}
