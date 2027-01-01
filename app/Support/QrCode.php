<?php

namespace App\Support;

use InvalidArgumentException;
use RuntimeException;

/**
 * Minimal pure-PHP QR Code encoder (byte mode, error correction M, versions 1-10).
 *
 * Produces inline SVG and PNG binary strings without GD, Imagick, or external services.
 */
final class QrCode
{
    /**
     * Error correction codewords per block for level M.
     *
     * @var array<int, int>
     */
    private const ECC_PER_BLOCK_M = [
        1 => 10,
        2 => 16,
        3 => 26,
        4 => 18,
        5 => 24,
        6 => 16,
        7 => 18,
        8 => 22,
        9 => 22,
        10 => 26,
    ];

    /**
     * Block groups for level M: [number of blocks, data codewords per block].
     *
     * @var array<int, list<array{int, int}>>
     */
    private const BLOCKS_M = [
        1 => [[1, 16]],
        2 => [[1, 28]],
        3 => [[1, 44]],
        4 => [[2, 32]],
        5 => [[2, 43]],
        6 => [[4, 27]],
        7 => [[4, 31]],
        8 => [[2, 38], [2, 39]],
        9 => [[3, 36], [2, 37]],
        10 => [[4, 43], [1, 44]],
    ];

    /**
     * Alignment pattern centre coordinates per version.
     *
     * @var array<int, list<int>>
     */
    private const ALIGNMENT_POSITIONS = [
        1 => [],
        2 => [6, 18],
        3 => [6, 22],
        4 => [6, 26],
        5 => [6, 30],
        6 => [6, 34],
        7 => [6, 22, 38],
        8 => [6, 24, 42],
        9 => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    /**
     * Version information bit streams for versions 7-10.
     *
     * @var array<int, int>
     */
    private const VERSION_INFO = [
        7 => 0x07C94,
        8 => 0x085BC,
        9 => 0x09A99,
        10 => 0x0A4D3,
    ];

    private const QUIET_ZONE = 4;

    /**
     * Return the QR module matrix as rows of booleans (true = dark).
     *
     * @return list<list<bool>>
     */
    public static function matrix(string $text): array
    {
        $version = self::chooseVersion($text);
        $data = self::buildDataCodewords($text, $version);
        $codewords = self::addEccAndInterleave($data, $version);

        $size = $version * 4 + 17;
        $modules = array_fill(0, $size, array_fill(0, $size, false));
        $isFunction = array_fill(0, $size, array_fill(0, $size, false));

        self::drawFunctionPatterns($modules, $isFunction, $version);
        self::drawCodewords($modules, $isFunction, $codewords);

        $bestMask = 0;
        $bestPenalty = PHP_INT_MAX;

        for ($mask = 0; $mask < 8; $mask++) {
            self::applyMask($modules, $isFunction, $mask);
            self::drawFormatBits($modules, $isFunction, $version, $mask);
            $penalty = self::penalty($modules);

            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMask = $mask;
            }

            self::applyMask($modules, $isFunction, $mask);
        }

        self::applyMask($modules, $isFunction, $bestMask);
        self::drawFormatBits($modules, $isFunction, $version, $bestMask);

        return $modules;
    }

    /**
     * Render the QR code as an inline SVG element.
     */
    public static function svg(string $text, int $size = 220): string
    {
        $modules = self::matrix($text);
        $moduleCount = count($modules);
        $total = $moduleCount + self::QUIET_ZONE * 2;
        $path = '';

        for ($y = 0; $y < $moduleCount; $y++) {
            $x = 0;

            while ($x < $moduleCount) {
                if (! $modules[$y][$x]) {
                    $x++;

                    continue;
                }

                $start = $x;

                while ($x < $moduleCount && $modules[$y][$x]) {
                    $x++;
                }

                $run = $x - $start;
                $path .= 'M'.($start + self::QUIET_ZONE).' '.($y + self::QUIET_ZONE)
                    .'h'.$run.'v1h-'.$run.'z';
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size
            .'" viewBox="0 0 '.$total.' '.$total.'" role="img" aria-label="Kode QR" shape-rendering="crispEdges">'
            .'<rect width="'.$total.'" height="'.$total.'" fill="#ffffff"/>'
            .'<path d="'.$path.'" fill="#111116"/>'
            .'</svg>';
    }

    /**
     * Render the QR code as a PNG binary string.
     */
    public static function png(string $text, int $scale = 6): string
    {
        if (! function_exists('gzcompress')) {
            throw new RuntimeException('Ekstensi zlib PHP dibutuhkan untuk membuat gambar PNG.');
        }

        $modules = self::matrix($text);
        $moduleCount = count($modules);
        $total = $moduleCount + self::QUIET_ZONE * 2;
        $scale = max(1, $scale);
        $pixelWidth = $total * $scale;
        $raw = '';

        for ($py = 0; $py < $total; $py++) {
            $row = [];

            for ($px = 0; $px < $total; $px++) {
                $mx = $px - self::QUIET_ZONE;
                $my = $py - self::QUIET_ZONE;
                $dark = $mx >= 0 && $mx < $moduleCount
                    && $my >= 0 && $my < $moduleCount
                    && $modules[$my][$mx];

                $value = $dark ? "\x00" : "\xFF";
                $row[] = str_repeat($value, $scale);
            }

            $line = "\x00".implode('', $row);

            for ($i = 0; $i < $scale; $i++) {
                $raw .= $line;
            }
        }

        $ihdr = pack('NNCCCCC', $pixelWidth, $pixelWidth, 8, 0, 0, 0, 0);

        return "\x89PNG\r\n\x1a\n"
            .self::pngChunk('IHDR', $ihdr)
            .self::pngChunk('IDAT', gzcompress($raw, 9))
            .self::pngChunk('IEND', '');
    }

    private static function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
    }

    private static function chooseVersion(string $text): int
    {
        $length = strlen($text);

        foreach (array_keys(self::BLOCKS_M) as $version) {
            $countBits = $version <= 9 ? 8 : 16;
            $capacityBits = self::dataCodewordCount($version) * 8;

            if (4 + $countBits + $length * 8 <= $capacityBits) {
                return $version;
            }
        }

        throw new InvalidArgumentException('Data terlalu panjang untuk kode QR.');
    }

    private static function dataCodewordCount(int $version): int
    {
        $total = 0;

        foreach (self::BLOCKS_M[$version] as [$blocks, $dataCodewords]) {
            $total += $blocks * $dataCodewords;
        }

        return $total;
    }

    /**
     * @return list<int>
     */
    private static function buildDataCodewords(string $text, int $version): array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $bits = [];
        self::appendBits($bits, 0x4, 4);
        self::appendBits($bits, count($bytes), $version <= 9 ? 8 : 16);

        foreach ($bytes as $byte) {
            self::appendBits($bits, $byte, 8);
        }

        $capacityBits = self::dataCodewordCount($version) * 8;
        $terminator = min(4, $capacityBits - count($bits));

        for ($i = 0; $i < $terminator; $i++) {
            $bits[] = 0;
        }

        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $data = [];

        for ($i = 0; $i < count($bits); $i += 8) {
            $byte = 0;

            for ($j = 0; $j < 8; $j++) {
                $byte = ($byte << 1) | $bits[$i + $j];
            }

            $data[] = $byte;
        }

        $padBytes = [0xEC, 0x11];
        $padIndex = 0;

        while (count($data) < self::dataCodewordCount($version)) {
            $data[] = $padBytes[$padIndex];
            $padIndex ^= 1;
        }

        return $data;
    }

    /**
     * @param  list<int>  $bits
     */
    private static function appendBits(array &$bits, int $value, int $length): void
    {
        for ($i = $length - 1; $i >= 0; $i--) {
            $bits[] = ($value >> $i) & 1;
        }
    }

    /**
     * @param  list<int>  $data
     * @return list<int>
     */
    private static function addEccAndInterleave(array $data, int $version): array
    {
        $blocks = [];
        $offset = 0;
        $eccLength = self::ECC_PER_BLOCK_M[$version];

        foreach (self::BLOCKS_M[$version] as [$blockCount, $dataLength]) {
            for ($i = 0; $i < $blockCount; $i++) {
                $blockData = array_slice($data, $offset, $dataLength);
                $offset += $dataLength;
                $blocks[] = [
                    'data' => $blockData,
                    'ecc' => self::rsRemainder($blockData, $eccLength),
                ];
            }
        }

        $maxData = 0;
        $maxEcc = 0;

        foreach ($blocks as $block) {
            $maxData = max($maxData, count($block['data']));
            $maxEcc = max($maxEcc, count($block['ecc']));
        }

        $result = [];

        for ($i = 0; $i < $maxData; $i++) {
            foreach ($blocks as $block) {
                if ($i < count($block['data'])) {
                    $result[] = $block['data'][$i];
                }
            }
        }

        for ($i = 0; $i < $maxEcc; $i++) {
            foreach ($blocks as $block) {
                if ($i < count($block['ecc'])) {
                    $result[] = $block['ecc'][$i];
                }
            }
        }

        return $result;
    }

    /**
     * @param  list<int>  $data
     * @return list<int>
     */
    private static function rsRemainder(array $data, int $degree): array
    {
        $divisor = array_fill(0, $degree, 0);
        $divisor[$degree - 1] = 1;
        $root = 1;

        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $divisor[$j] = self::gfMultiply($divisor[$j], $root);

                if ($j + 1 < $degree) {
                    $divisor[$j] ^= $divisor[$j + 1];
                }
            }

            $root = self::gfMultiply($root, 2);
        }

        $result = array_fill(0, $degree, 0);

        foreach ($data as $byte) {
            $factor = $byte ^ $result[0];
            array_shift($result);
            $result[] = 0;

            for ($i = 0; $i < $degree; $i++) {
                $result[$i] ^= self::gfMultiply($divisor[$i], $factor);
            }
        }

        return $result;
    }

    private static function gfMultiply(int $x, int $y): int
    {
        $z = 0;

        for ($i = 7; $i >= 0; $i--) {
            $z = (($z << 1) ^ ((($z >> 7) & 1) * 0x11D)) & 0xFF;
            $z ^= (($y >> $i) & 1) * $x;
        }

        return $z & 0xFF;
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private static function drawFunctionPatterns(array &$modules, array &$isFunction, int $version): void
    {
        $size = count($modules);

        for ($i = 0; $i < $size; $i++) {
            self::setFunctionModule($modules, $isFunction, 6, $i, $i % 2 === 0);
            self::setFunctionModule($modules, $isFunction, $i, 6, $i % 2 === 0);
        }

        self::drawFinderPattern($modules, $isFunction, 3, 3);
        self::drawFinderPattern($modules, $isFunction, $size - 4, 3);
        self::drawFinderPattern($modules, $isFunction, 3, $size - 4);

        $positions = self::ALIGNMENT_POSITIONS[$version];
        $count = count($positions);

        for ($i = 0; $i < $count; $i++) {
            for ($j = 0; $j < $count; $j++) {
                $isCorner = ($i === 0 && $j === 0)
                    || ($i === 0 && $j === $count - 1)
                    || ($i === $count - 1 && $j === 0);

                if (! $isCorner) {
                    self::drawAlignmentPattern($modules, $isFunction, $positions[$i], $positions[$j]);
                }
            }
        }

        self::drawFormatBits($modules, $isFunction, $version, 0);

        if ($version >= 7) {
            $bits = self::VERSION_INFO[$version];

            for ($i = 0; $i < 18; $i++) {
                $bit = (($bits >> $i) & 1) !== 0;
                $a = $size - 11 + $i % 3;
                $b = intdiv($i, 3);
                self::setFunctionModule($modules, $isFunction, $a, $b, $bit);
                self::setFunctionModule($modules, $isFunction, $b, $a, $bit);
            }
        }
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private static function drawFinderPattern(array &$modules, array &$isFunction, int $centerX, int $centerY): void
    {
        $size = count($modules);

        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $x = $centerX + $dx;
                $y = $centerY + $dy;

                if ($x < 0 || $x >= $size || $y < 0 || $y >= $size) {
                    continue;
                }

                $distance = max(abs($dx), abs($dy));
                self::setFunctionModule($modules, $isFunction, $x, $y, $distance !== 2 && $distance !== 4);
            }
        }
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private static function drawAlignmentPattern(array &$modules, array &$isFunction, int $centerX, int $centerY): void
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                self::setFunctionModule(
                    $modules,
                    $isFunction,
                    $centerX + $dx,
                    $centerY + $dy,
                    max(abs($dx), abs($dy)) !== 1,
                );
            }
        }
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private static function drawFormatBits(array &$modules, array &$isFunction, int $version, int $mask): void
    {
        $size = count($modules);
        $data = $mask;
        $remainder = $data;

        for ($i = 0; $i < 10; $i++) {
            $remainder = ($remainder << 1) ^ ((($remainder >> 9) & 1) * 0x537);
        }

        $bits = (($data << 10) | $remainder) ^ 0x5412;

        for ($i = 0; $i <= 5; $i++) {
            self::setFunctionModule($modules, $isFunction, 8, $i, self::bit($bits, $i));
        }

        self::setFunctionModule($modules, $isFunction, 8, 7, self::bit($bits, 6));
        self::setFunctionModule($modules, $isFunction, 8, 8, self::bit($bits, 7));
        self::setFunctionModule($modules, $isFunction, 7, 8, self::bit($bits, 8));

        for ($i = 9; $i < 15; $i++) {
            self::setFunctionModule($modules, $isFunction, 14 - $i, 8, self::bit($bits, $i));
        }

        for ($i = 0; $i < 8; $i++) {
            self::setFunctionModule($modules, $isFunction, $size - 1 - $i, 8, self::bit($bits, $i));
        }

        for ($i = 8; $i < 15; $i++) {
            self::setFunctionModule($modules, $isFunction, 8, $size - 15 + $i, self::bit($bits, $i));
        }

        self::setFunctionModule($modules, $isFunction, 8, $size - 8, true);
    }

    private static function bit(int $value, int $index): bool
    {
        return (($value >> $index) & 1) !== 0;
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private static function setFunctionModule(array &$modules, array &$isFunction, int $x, int $y, bool $dark): void
    {
        $modules[$y][$x] = $dark;
        $isFunction[$y][$x] = true;
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunction
     * @param  list<int>  $codewords
     */
    private static function drawCodewords(array &$modules, array &$isFunction, array $codewords): void
    {
        $size = count($modules);
        $bitLength = count($codewords) * 8;
        $bitIndex = 0;

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }

            for ($vertical = 0; $vertical < $size; $vertical++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? $size - 1 - $vertical : $vertical;

                    if (! $isFunction[$y][$x] && $bitIndex < $bitLength) {
                        $modules[$y][$x] = (($codewords[$bitIndex >> 3] >> (7 - ($bitIndex & 7))) & 1) !== 0;
                        $bitIndex++;
                    }
                }
            }
        }
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private static function applyMask(array &$modules, array $isFunction, int $mask): void
    {
        $size = count($modules);

        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($isFunction[$y][$x]) {
                    continue;
                }

                $invert = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($y, 2) + intdiv($x, 3)) % 2 === 0,
                    5 => ($x * $y) % 2 + ($x * $y) % 3 === 0,
                    6 => (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0,
                    default => (($x + $y) % 2 + ($x * $y) % 3) % 2 === 0,
                };

                if ($invert) {
                    $modules[$y][$x] = ! $modules[$y][$x];
                }
            }
        }
    }

    /**
     * @param  list<list<bool>>  $modules
     */
    private static function penalty(array $modules): int
    {
        $size = count($modules);
        $score = 0;

        for ($y = 0; $y < $size; $y++) {
            $runColor = false;
            $runLength = 0;

            for ($x = 0; $x < $size; $x++) {
                if ($modules[$y][$x] === $runColor) {
                    $runLength++;

                    if ($runLength === 5) {
                        $score += 3;
                    } elseif ($runLength > 5) {
                        $score++;
                    }
                } else {
                    $runColor = $modules[$y][$x];
                    $runLength = 1;
                }
            }
        }

        for ($x = 0; $x < $size; $x++) {
            $runColor = false;
            $runLength = 0;

            for ($y = 0; $y < $size; $y++) {
                if ($modules[$y][$x] === $runColor) {
                    $runLength++;

                    if ($runLength === 5) {
                        $score += 3;
                    } elseif ($runLength > 5) {
                        $score++;
                    }
                } else {
                    $runColor = $modules[$y][$x];
                    $runLength = 1;
                }
            }
        }

        for ($y = 0; $y < $size - 1; $y++) {
            for ($x = 0; $x < $size - 1; $x++) {
                $color = $modules[$y][$x];

                if ($color === $modules[$y][$x + 1]
                    && $color === $modules[$y + 1][$x]
                    && $color === $modules[$y + 1][$x + 1]) {
                    $score += 3;
                }
            }
        }

        $finderPattern = [true, false, true, true, true, false, true];

        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x <= $size - 7; $x++) {
                $matches = true;

                for ($i = 0; $i < 7; $i++) {
                    if ($modules[$y][$x + $i] !== $finderPattern[$i]) {
                        $matches = false;

                        break;
                    }
                }

                if (! $matches) {
                    continue;
                }

                $beforeLight = true;

                for ($i = $x - 4; $i < $x; $i++) {
                    if ($i >= 0 && $i < $size && $modules[$y][$i]) {
                        $beforeLight = false;

                        break;
                    }
                }

                $afterLight = true;

                for ($i = $x + 7; $i < $x + 11; $i++) {
                    if ($i >= 0 && $i < $size && $modules[$y][$i]) {
                        $afterLight = false;

                        break;
                    }
                }

                if ($beforeLight || $afterLight) {
                    $score += 40;
                }
            }
        }

        for ($x = 0; $x < $size; $x++) {
            for ($y = 0; $y <= $size - 7; $y++) {
                $matches = true;

                for ($i = 0; $i < 7; $i++) {
                    if ($modules[$y + $i][$x] !== $finderPattern[$i]) {
                        $matches = false;

                        break;
                    }
                }

                if (! $matches) {
                    continue;
                }

                $beforeLight = true;

                for ($i = $y - 4; $i < $y; $i++) {
                    if ($i >= 0 && $i < $size && $modules[$i][$x]) {
                        $beforeLight = false;

                        break;
                    }
                }

                $afterLight = true;

                for ($i = $y + 7; $i < $y + 11; $i++) {
                    if ($i >= 0 && $i < $size && $modules[$i][$x]) {
                        $afterLight = false;

                        break;
                    }
                }

                if ($beforeLight || $afterLight) {
                    $score += 40;
                }
            }
        }

        $dark = 0;

        foreach ($modules as $row) {
            foreach ($row as $cell) {
                if ($cell) {
                    $dark++;
                }
            }
        }

        $total = $size * $size;
        $score += intdiv(abs($dark * 20 - $total * 10), $total) * 10;

        return $score;
    }
}
