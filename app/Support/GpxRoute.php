<?php

namespace App\Support;

use DOMDocument;
use DOMXPath;

class GpxRoute
{
    private const VIEW_WIDTH = 320.0;

    private const VIEW_HEIGHT = 180.0;

    private const PADDING = 12.0;

    private const MAX_POINTS = 160;

    /**
     * Analyze raw GPX XML into a small normalized preview for the public event page.
     *
     * @return array{points: list<array{0: float, 1: float}>, distance_km: float, elevation_gain_m: int|null, point_count: int}|null
     */
    public static function analyze(string $contents): ?array
    {
        if (trim($contents) === '' || stripos($contents, '<gpx') === false) {
            return null;
        }

        $previousUseErrors = libxml_use_internal_errors(true);

        try {
            $document = new DOMDocument;
            $loaded = $document->loadXML($contents, LIBXML_NONET | LIBXML_NOCDATA | LIBXML_COMPACT);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousUseErrors);
        }

        if (! $loaded) {
            return null;
        }

        $xpath = new DOMXPath($document);
        $nodes = $xpath->query('//*[local-name()="trkpt"] | //*[local-name()="rtept"]');

        if ($nodes === false || $nodes->length < 2) {
            return null;
        }

        $coordinates = [];

        foreach ($nodes as $node) {
            if (! $node instanceof \DOMElement) {
                continue;
            }

            if (! $node->hasAttribute('lat') || ! $node->hasAttribute('lon')) {
                continue;
            }

            $lat = (float) $node->getAttribute('lat');
            $lon = (float) $node->getAttribute('lon');

            if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
                continue;
            }

            $elevation = null;

            foreach ($node->childNodes as $child) {
                if ($child->localName === 'ele' && is_numeric(trim((string) $child->textContent))) {
                    $elevation = (float) trim((string) $child->textContent);
                    break;
                }
            }

            $coordinates[] = [
                'lat' => $lat,
                'lon' => $lon,
                'ele' => $elevation,
            ];
        }

        $pointCount = count($coordinates);

        if ($pointCount < 2) {
            return null;
        }

        $distanceMeters = 0.0;
        $elevationGain = 0.0;
        $hasElevation = false;

        for ($index = 0; $index < $pointCount; $index++) {
            if ($coordinates[$index]['ele'] !== null) {
                $hasElevation = true;

                if ($index > 0 && $coordinates[$index - 1]['ele'] !== null) {
                    $gain = $coordinates[$index]['ele'] - $coordinates[$index - 1]['ele'];

                    if ($gain > 0) {
                        $elevationGain += $gain;
                    }
                }
            }

            if ($index === 0) {
                continue;
            }

            $distanceMeters += self::haversineMeters(
                $coordinates[$index - 1]['lat'],
                $coordinates[$index - 1]['lon'],
                $coordinates[$index]['lat'],
                $coordinates[$index]['lon'],
            );
        }

        $sampled = self::sample($coordinates);

        // Recompute distance and elevation over the full route (already done above) and project sampled points.
        $latitudes = array_column($sampled, 'lat');
        $longitudes = array_column($sampled, 'lon');
        $minLat = min($latitudes);
        $maxLat = max($latitudes);
        $minLon = min($longitudes);
        $maxLon = max($longitudes);

        $latSpan = $maxLat - $minLat;
        $lonSpan = $maxLon - $minLon;
        $availableWidth = self::VIEW_WIDTH - (self::PADDING * 2);
        $availableHeight = self::VIEW_HEIGHT - (self::PADDING * 2);

        $scale = min(
            $lonSpan > 0 ? $availableWidth / $lonSpan : INF,
            $latSpan > 0 ? $availableHeight / $latSpan : INF,
        );

        if (! is_finite($scale)) {
            $scale = 1.0;
        }

        $drawnWidth = $lonSpan * $scale;
        $drawnHeight = $latSpan * $scale;
        $offsetX = self::PADDING + (($availableWidth - $drawnWidth) / 2);
        $offsetY = self::PADDING + (($availableHeight - $drawnHeight) / 2);

        $points = [];

        foreach ($sampled as $point) {
            $x = $offsetX + (($point['lon'] - $minLon) * $scale);
            $y = $offsetY + (($maxLat - $point['lat']) * $scale);

            $points[] = [round($x, 1), round($y, 1)];
        }

        return [
            'points' => $points,
            'distance_km' => round($distanceMeters / 1000, 2),
            'elevation_gain_m' => $hasElevation ? (int) round($elevationGain) : null,
            'point_count' => $pointCount,
        ];
    }

    /**
     * @param  list<array{lat: float, lon: float, ele: float|null}>  $coordinates
     * @return list<array{lat: float, lon: float, ele: float|null}>
     */
    private static function sample(array $coordinates): array
    {
        $count = count($coordinates);

        if ($count <= self::MAX_POINTS) {
            return $coordinates;
        }

        $sampled = [];
        $lastIndex = $count - 1;
        $previousIndex = -1;

        for ($step = 0; $step < self::MAX_POINTS; $step++) {
            $index = (int) round(($step / (self::MAX_POINTS - 1)) * $lastIndex);

            if ($index === $previousIndex) {
                continue;
            }

            $previousIndex = $index;
            $sampled[] = $coordinates[$index];
        }

        return $sampled;
    }

    private static function haversineMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0;
        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);
        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lonDelta / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a)));
    }
}
