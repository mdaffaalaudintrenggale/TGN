<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Support\SiteSettings;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Seed the site content only when it has never been saved before.
     */
    public function run(): void
    {
        Setting::query()->firstOrCreate(
            ['key' => SiteSettings::KEY],
            ['value' => SiteSettings::defaults()],
        );
    }
}
