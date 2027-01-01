@php
    $faviconUrl = $site['brand']['logo_url'] ?? null;
@endphp

@if (! empty($faviconUrl))
    <link rel="icon" href="{{ route('favicon', ['v' => substr(sha1((string) $faviconUrl), 0, 8)]) }}" type="image/svg+xml">
@else
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
@endif
