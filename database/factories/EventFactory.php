<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = 'Long Run '.fake()->unique()->city();
        $start = now()->addDays(fake()->numberBetween(3, 45))->setTime(5, 30);

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(100, 9999),
            'category' => 'Long Run',
            'excerpt' => 'Lari pagi santai menyusuri kota, terbuka untuk semua pace.',
            'description' => "Kami berkumpul di titik start, melakukan pemanasan bersama, lalu berlari santai dengan pemandu pace.\n\nSetelah selesai, ada sesi pendinginan dan sarapan bareng.",
            'highlights' => ['Pemandu pace', 'Pos air', 'Sarapan bareng'],
            'rundown' => [
                ['time' => '05.15', 'activity' => 'Kumpul dan pemanasan'],
                ['time' => '05.30', 'activity' => 'Start bersama'],
                ['time' => '07.00', 'activity' => 'Pendinginan dan sarapan'],
            ],
            'categories' => ['6K', '12K'],
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHours(3),
            'location' => 'Taman Film',
            'city' => 'Bandung',
            'maps_url' => 'https://maps.google.com/?q=Taman+Film+Bandung',
            'pickup_location' => 'Taman Film, Jl. Balai Kota',
            'pickup_info' => 'Tunjukkan kode tiket atau QR peserta di meja pengambilan race pack mulai pukul 05.00 WIB.',
            'distance_label' => '12 km',
            'price' => 0,
            'quota' => 50,
            'poster_url' => '/images/seed/g23.jpg',
            'registration_open' => true,
            'status' => Event::STATUS_PUBLISHED,
            'featured' => false,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => Event::STATUS_DRAFT]);
    }

    public function past(): static
    {
        return $this->state(function (): array {
            $start = now()->subDays(fake()->numberBetween(7, 60))->setTime(5, 30);

            return ['starts_at' => $start, 'ends_at' => $start->copy()->addHours(3)];
        });
    }

    public function featured(): static
    {
        return $this->state(fn (): array => ['featured' => true]);
    }
}
