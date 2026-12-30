@php
    $faviconUrl = $site['brand']['logo_url'] ?? null;
    $faviconExtension = $faviconUrl
        ? strtolower(pathinfo((string) parse_url($faviconUrl, PHP_URL_PATH), PATHINFO_EXTENSION))
        : '';
    $faviconType = match ($faviconExtension) {
        'jpg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'svg' => 'image/svg+xml',
        default => null,
    };
@endphp

@if ($faviconUrl)
    <link rel="icon" href="{{ $faviconUrl }}"@if ($faviconType) type="{{ $faviconType }}"@endif>
@else
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
@endif
