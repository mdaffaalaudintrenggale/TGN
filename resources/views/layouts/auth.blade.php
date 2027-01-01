<!DOCTYPE html>
@php
    $copy = $site['copy'] ?? \App\Support\SiteSettings::copyDefaults();
    $defaultMode = ($site['appearance']['default_mode'] ?? 'dark') === 'light' ? 'light' : 'dark';
    $patternEnabled = (bool) ($site['appearance']['pattern'] ?? true);
    $defaultPaper = $defaultMode === 'light'
        ? ($site['theme_light']['paper'] ?? '#fdfaf6')
        : ($site['theme']['paper'] ?? '#111116');
    $initialThemeLabel = $defaultMode === 'light' ? $copy['global']['theme_to_dark'] : $copy['global']['theme_to_light'];
    $logoScale = \App\Support\SiteSettings::logoScale($site['brand'] ?? []);
@endphp
<html lang="id" data-theme="{{ $defaultMode }}" data-default-theme="{{ $defaultMode }}" data-pattern="{{ $patternEnabled ? 'on' : 'off' }}" data-theme-to-light="{{ $copy['global']['theme_to_light'] }}" data-theme-to-dark="{{ $copy['global']['theme_to_dark'] }}" data-theme-mode-light="{{ $copy['global']['theme_mode_light'] }}" data-theme-mode-dark="{{ $copy['global']['theme_mode_dark'] }}" style="--brand-logo-scale: {{ $logoScale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $copy['auth']['admin_meta_title']) | {{ $site['brand']['site_name'] }}</title>
    <meta name="description" content="@yield('meta_description', 'Halaman masuk pengelola '.$site['brand']['site_name'].'.')">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="{{ $defaultPaper }}">
    <script>
        (() => {
            try {
                const saved = localStorage.getItem('gelombang-theme');
                if (saved === 'light' || saved === 'dark') {
                    document.documentElement.dataset.theme = saved;
                }
            } catch (error) {}
        })();
    </script>
    @include('partials.favicon')
    <link rel="preload" href="/fonts/manrope-500-latin-7.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/manrope-700-latin-13.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/fonts/fonts.css">
    <link rel="stylesheet" href="/css/public.css?v=17">
    @include('partials.theme')
</head>
<body class="auth-body @yield('body_class')">
    @include('partials.page-skeleton')
    <canvas class="site-topography" data-topography aria-hidden="true"></canvas>
    <div class="auth-ambient" aria-hidden="true">
        <span class="auth-ambient__orb auth-ambient__orb--one"></span>
        <span class="auth-ambient__orb auth-ambient__orb--two"></span>
        <span class="auth-ambient__orb auth-ambient__orb--three"></span>
    </div>
    <button type="button" class="rv-theme-toggle auth-theme-toggle" data-theme-toggle aria-label="{{ $initialThemeLabel }}" aria-pressed="{{ $defaultMode === 'light' ? 'true' : 'false' }}">
        <span class="rv-theme-toggle__sun" aria-hidden="true"><x-icon name="sun" width="18" height="18" /></span>
        <span class="rv-theme-toggle__moon" aria-hidden="true"><x-icon name="moon" width="18" height="18" /></span>
    </button>
    <main class="auth-wrap @yield('wrap_class')">
        <div class="auth-brand">
            <a class="auth-logo" href="{{ route('home') }}">
                @if (! empty($site['brand']['logo_url']))
                    <img src="{{ $site['brand']['logo_url'] }}" alt="">
                @else
                    <span class="rv-nav__mark" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" focusable="false">
                            <path d="M3 9c3-4 6-4 9 0s6 4 9 0" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                            <path d="M3 15c3-4 6-4 9 0s6 4 9 0" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                        </svg>
                    </span>
                @endif
                <span>{{ $site['brand']['site_name'] }}</span>
            </a>
            <p class="auth-brand__tagline">{{ $site['brand']['tagline'] }}</p>
        </div>

        <div class="auth-card card">
            @include('partials.flash')
            @yield('content')
        </div>

        <p class="auth-back"><a href="{{ route('home') }}">{{ $copy['auth']['back_home'] }}</a></p>
    </main>
    <script src="/js/site.js?v=14" defer></script>
    <script src="/js/topography.js?v=3" defer></script>
</body>
</html>
