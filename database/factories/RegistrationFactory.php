<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake('id_ID')->name();

        return [
            'event_id' => Event::factory(),
            'code' => 'GR-'.strtoupper(Str::random(6)),
            'full_name' => $name,
            'email' => Str::lower(Str::ascii(str_replace(' ', '.', $name))).'.'.fake()->unique()->numberBetween(10, 9999).'@example.com',
            'phone' => '08'.fake()->numerify('##########'),
            'gender' => fake()->randomElement(['Laki-laki', 'Perempuan']),
            'birth_date' => fake()->dateTimeBetween('-45 years', '-16 years')->format('Y-m-d'),
            'emergency_name' => fake('id_ID')->name(),
            'emergency_phone' => '08'.fake()->numerify('##########'),
            'jersey_size' => fake()->randomElement(['S', 'M', 'L', 'XL']),
            'category' => '10K',
            'notes' => null,
            'status' => Registration::STATUS_PENDING,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (): array => ['status' => Registration::STATUS_CONFIRMED]);
    }

    public function attended(): static
    {
        return $this->state(fn (): array => ['status' => Registration::STATUS_ATTENDED]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => ['status' => Registration::STATUS_CANCELLED]);
    }
}
