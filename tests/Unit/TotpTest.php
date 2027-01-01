<?php

namespace Tests\Unit;

use App\Support\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    public function test_totp_matches_rfc_6238_sha1_vector(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        $this->assertSame('287082', Totp::code($secret, intdiv(59, 30)));
        $this->assertSame(1, Totp::verify($secret, '287082', 0, 59));
        $this->assertNull(Totp::verify($secret, '000000', 0, 59));
    }

    public function test_generated_secret_is_valid_base32_and_otpauth_url_is_well_formed(): void
    {
        $secret = Totp::generateSecret(32);

        $this->assertSame(32, strlen($secret));
        $this->assertMatchesRegularExpression('/^[A-Z2-7]+$/', $secret);

        $url = Totp::otpauthUrl('Gelombang Run', 'admin@example.com', $secret);

        $this->assertStringStartsWith('otpauth://totp/Gelombang%20Run:admin%40example.com?', $url);
        $this->assertStringContainsString('secret='.$secret, $url);
        $this->assertStringContainsString('algorithm=SHA1', $url);
        $this->assertStringContainsString('digits=6', $url);
    }

    public function test_verify_rejects_non_numeric_and_wrong_length_codes(): void
    {
        $secret = Totp::generateSecret();
        $code = Totp::code($secret, intdiv(1000, 30));

        $this->assertNull(Totp::verify($secret, 'abcdef', 0, 1000));
        $this->assertNull(Totp::verify($secret, '12345', 0, 1000));
        $this->assertSame(intdiv(1000, 30), Totp::verify($secret, $code, 0, 1000));
    }
}
