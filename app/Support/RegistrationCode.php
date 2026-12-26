<?php

namespace App\Support;

use App\Models\Registration;
use RuntimeException;

class RegistrationCode
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function generate(): string
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $suffix = '';

            for ($i = 0; $i < 6; $i++) {
                $suffix .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }

            $code = 'GR-'.$suffix;

            if (! Registration::query()->where('code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('Kode pendaftaran gagal dibuat. Silakan coba lagi.');
    }
}
