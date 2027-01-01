<?php

namespace Tests\Unit;

use App\Support\QrCode;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class QrCodeTest extends TestCase
{
    public function test_matrix_has_square_dimensions_and_finder_patterns(): void
    {
        $matrix = QrCode::matrix('https://example.com/tiket/GR-ABC234');

        $size = count($matrix);
        $this->assertGreaterThanOrEqual(21, $size);
        $this->assertSame(0, ($size - 17) % 4);

        foreach ($matrix as $row) {
            $this->assertCount($size, $row);
            foreach ($row as $cell) {
                $this->assertIsBool($cell);
            }
        }

        foreach ([0, 1, 2, 3, 4, 5, 6] as $index) {
            $this->assertTrue($matrix[0][$index], 'Batas atas finder pattern kiri atas.');
            $this->assertTrue($matrix[6][$index], 'Batas bawah finder pattern kiri atas.');
            $this->assertTrue($matrix[$index][0], 'Batas kiri finder pattern kiri atas.');
            $this->assertTrue($matrix[$index][6], 'Batas kanan finder pattern kiri atas.');
        }

        $this->assertFalse($matrix[1][1]);
        $this->assertTrue($matrix[3][3]);
        $this->assertTrue($matrix[0][$size - 1]);
        $this->assertTrue($matrix[$size - 1][0]);
    }

    public function test_matrix_is_deterministic_for_the_same_input(): void
    {
        $first = QrCode::matrix('GR-SAMA23');
        $second = QrCode::matrix('GR-SAMA23');

        $this->assertSame($first, $second);
        $this->assertNotSame($first, QrCode::matrix('GR-BEDA23'));
    }

    public function test_svg_output_is_inline_and_uses_quiet_zone(): void
    {
        $svg = QrCode::svg('GR-SVG234', 200);

        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringContainsString('viewBox="0 0 29 29"', $svg);
        $this->assertStringContainsString('width="200"', $svg);
        $this->assertStringContainsString('height="200"', $svg);
        $this->assertStringContainsString('<path', $svg);
        $this->assertStringNotContainsString('<script', $svg);
        $this->assertStringEndsWith('</svg>', trim($svg));
    }

    public function test_png_output_is_a_valid_png_binary(): void
    {
        $png = QrCode::png('GR-PNG234', 4);

        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $png);
        $this->assertStringContainsString('IHDR', $png);
        $this->assertStringContainsString('IDAT', $png);
        $this->assertStringEndsWith('IEND'."\xAE\x42\x60\x82", $png);

        $dimensions = unpack('Nwidth/Nheight', substr($png, 16, 8));
        $this->assertIsArray($dimensions);
        $this->assertSame($dimensions['width'], $dimensions['height']);
        $this->assertGreaterThan(100, $dimensions['width']);
    }

    public function test_payload_at_maximum_capacity_is_accepted_and_longer_payload_is_rejected(): void
    {
        $matrix = QrCode::matrix(str_repeat('a', 213));
        $this->assertCount(57, $matrix);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Data terlalu panjang untuk kode QR.');

        QrCode::matrix(str_repeat('a', 214));
    }
}
