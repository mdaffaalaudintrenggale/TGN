<?php

namespace Database\Factories;

use App\Models\GalleryPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GalleryPhoto>
 */
class GalleryPhotoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Dokumentasi '.fake()->words(3, true),
            'caption' => 'Sesi latihan rutin komunitas.',
            'image_url' => '/images/seed/g23.jpg',
            'width' => 1600,
            'height' => 1200,
            'album' => 'Latihan Rutin',
            'event_id' => null,
            'photographer' => 'Dokumentasi komunitas',
            'credit_url' => null,
            'license' => null,
            'featured' => false,
            'sort_order' => 0,
        ];
    }
}
