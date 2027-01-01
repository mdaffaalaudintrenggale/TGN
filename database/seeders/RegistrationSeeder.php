<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Registration;
use App\Support\RegistrationCode;
use Illuminate\Database\Seeder;

class RegistrationSeeder extends Seeder
{
    /**
     * Seed sample registrations so the admin dashboard and tables have real rows to show.
     */
    public function run(): void
    {
        if (Registration::query()->exists()) {
            return;
        }

        $plan = [
            'gelombang-run-10k' => 34,
            'trail-ceria-dago' => 19,
            'long-run-minggu-pagi' => 14,
            'night-run-gasibu' => 23,
            'half-marathon-prep' => 12,
            'relay-4x2k' => 10,
            'gelombang-run-10k-desember' => 28,
            'trail-ceria-dago-november' => 18,
            'fun-run-keluarga' => 21,
        ];

        $sizes = ['S', 'M', 'L', 'XL', 'XXL'];
        $codes = app(RegistrationCode::class);

        foreach ($plan as $slug => $count) {
            $event = Event::query()->where('slug', $slug)->first();

            if (! $event) {
                continue;
            }

            $isPast = $event->starts_at->isPast();
            $participantNumber = 0;

            for ($i = 0; $i < $count; $i++) {
                $name = fake('id_ID')->name();
                $email = strtolower(str_replace([' ', "'"], ['.', ''], $name)).'.'.($i + 1).'@example.com';

                if (Registration::query()->where('event_id', $event->id)->where('email', $email)->exists()) {
                    continue;
                }

                if ($isPast) {
                    $status = match (true) {
                        $i % 11 === 0 => Registration::STATUS_CANCELLED,
                        $i % 9 === 0 => Registration::STATUS_CONFIRMED,
                        default => Registration::STATUS_ATTENDED,
                    };
                } else {
                    $status = match (true) {
                        $i % 10 === 0 => Registration::STATUS_CANCELLED,
                        $i % 3 === 0 => Registration::STATUS_PENDING,
                        default => Registration::STATUS_CONFIRMED,
                    };
                }

                $createdAt = now()->subDays(random_int(1, 24))->subMinutes(random_int(0, 600));
                $isPaid = in_array($status, [Registration::STATUS_CONFIRMED, Registration::STATUS_ATTENDED], true);
                $paidAt = $isPaid ? $createdAt->copy()->addMinutes(15) : null;
                $paymentMethod = $isPaid ? ($event->price <= 0 ? 'free' : 'manual') : null;

                if ($isPaid) {
                    $participantNumber++;
                }

                Registration::query()->create([
                    'event_id' => $event->id,
                    'code' => $codes->generate(),
                    'full_name' => $name,
                    'email' => $email,
                    'phone' => '08'.fake()->numerify('##########'),
                    'gender' => $i % 2 === 0 ? 'Perempuan' : 'Laki-laki',
                    'birth_date' => fake()->dateTimeBetween('-48 years', '-15 years')->format('Y-m-d'),
                    'emergency_name' => fake('id_ID')->name(),
                    'emergency_phone' => '08'.fake()->numerify('##########'),
                    'jersey_size' => $sizes[$i % count($sizes)],
                    'category' => $event->categoryOptions()[$i % count($event->categoryOptions())],
                    'notes' => $i % 7 === 0 ? 'Punya riwayat asma ringan, membawa inhaler sendiri.' : null,
                    'status' => $status,
                    'payment_status' => $isPaid ? Registration::PAYMENT_PAID : Registration::PAYMENT_UNPAID,
                    'payment_method' => $paymentMethod,
                    'paid_at' => $paidAt,
                    'participant_number' => $isPaid ? $participantNumber : null,
                    'ticket_email_sent_at' => $paidAt,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }
        }
    }
}
