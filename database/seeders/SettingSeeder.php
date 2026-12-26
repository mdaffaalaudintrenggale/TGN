<?php

namespace Database\Seeders;

use App\Support\SiteSettings;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Seed the site content.
     */
    public function run(): void
    {
        SiteSettings::save(SiteSettings::defaults());
    }
}
