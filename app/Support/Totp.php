<?php

namespace App\Support;

class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public const PERIOD = 30;

    public const DIGITS = 6;

    public static function generateSecret(int $length = 32): string
    {
        $secret = '';

        for ($i = 0; $i < $length; $i++) {
            $secret .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $secret;
    }

    public static function code(string $secret, ?int $timeSlice = null, int $digits = self::DIGITS, int $period = self::PERIOD): string
    {
        $slice = $timeSlice ?? intdiv(time(), $period);
        $key = self::base32Decode($secret);

        if ($key === '') {
            return '';
        }

        $hash = hash_hmac('sha1', pack('J', $slice), $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $binary = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);
        $modulo = 10 ** $digits;

        return str_pad((string) ($binary % $modulo), $digits, '0', STR_PAD_LEFT);
    }

    /**
     * Verify a TOTP code and return the matched time slice (for replay protection).
     */
    public static function verify(string $secret, string $code, int $window = 1, ?int $now = null): ?int
    {
        $clean = preg_replace('/\s+/', '', trim($code)) ?? '';

        if (strlen($clean) !== self::DIGITS || ! ctype_digit($clean)) {
            return null;
        }

        $current = intdiv($now ?? time(), self::PERIOD);

        for ($offset = -$window; $offset <= $window; $offset++) {
            $slice = $current + $offset;

            if ($slice < 0) {
                continue;
            }

            $expected = self::code($secret, $slice);

            if ($expected !== '' && hash_equals($expected, $clean)) {
                return $slice;
            }
        }

        return null;
    }

    public static function otpauthUrl(string $issuer, string $account, string $secret): string
    {
        $label = rawurlencode($issuer).':'.rawurlencode($account);
        $query = http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => self::DIGITS,
            'period' => self::PERIOD,
        ], '', '&', PHP_QUERY_RFC3986);

        return 'otpauth://totp/'.$label.'?'.$query;
    }

    private static function base32Decode(string $secret): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret) ?? '');
        $buffer = 0;
        $bitsLeft = 0;
        $output = '';

        foreach (str_split($clean) as $character) {
            $value = strpos(self::ALPHABET, $character);

            if ($value === false) {
                continue;
            }

            $buffer = ($buffer << 5) | $value;
            $bitsLeft += 5;

            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }
}
