<?php

use App\Models\Event;
use App\Models\GalleryPhoto;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Hash;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$admin = User::query()->updateOrCreate(
    ['email' => 'admin@e2e.test'],
    [
        'name' => 'Admin E2E',
        'password' => Hash::make('rahasia-admin-123'),
        'is_admin' => true,
        'email_verified_at' => now(),
    ],
);

$event = Event::query()->updateOrCreate(
    ['slug' => 'e2e-gelombang-run'],
    [
        'title' => 'E2E Gelombang Run 10K',
        'category' => 'Road Run',
        'excerpt' => 'Event uji browser untuk alur pendaftaran Gelombang Run.',
        'description' => "Event uji browser end-to-end.\n\nMemiliki dua kategori lari dan pendaftaran terbuka.",
        'highlights' => ['Jersey teknis', 'Medali finisher', 'Pos air'],
        'rundown' => [
            ['time' => '05.00', 'activity' => 'Kumpul dan pemanasan'],
            ['time' => '05.30', 'activity' => 'Start bersama'],
        ],
        'categories' => ['5K', '10K'],
        'starts_at' => now()->addDays(14)->setTime(5, 30),
        'ends_at' => now()->addDays(14)->setTime(9, 0),
        'location' => 'Gedung Sate',
        'city' => 'Bandung',
        'maps_url' => 'https://maps.google.com/?q=Gedung+Sate+Bandung',
        'distance_label' => '10 km',
        'price' => 75000,
        'quota' => 100,
        'poster_url' => '/images/seed/g17.jpg',
        'registration_open' => true,
        'status' => Event::STATUS_PUBLISHED,
        'featured' => true,
    ],
);

GalleryPhoto::query()->updateOrCreate(
    ['title' => 'E2E Latihan Pagi'],
    [
        'caption' => 'Dokumentasi latihan pagi komunitas.',
        'image_url' => '/images/seed/g23.jpg',
        'width' => 1600,
        'height' => 1200,
        'album' => 'Latihan Rutin',
        'event_id' => $event->id,
        'photographer' => 'Tim E2E',
        'license' => 'CC BY 4.0',
        'featured' => true,
        'sort_order' => 1,
    ],
);

echo json_encode([
    'admin_email' => $admin->email,
    'admin_password' => 'rahasia-admin-123',
    'event_slug' => $event->slug,
    'event_title' => $event->title,
], JSON_UNESCAPED_SLASHES).PHP_EOL;
