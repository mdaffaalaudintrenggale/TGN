<!DOCTYPE html>
@php
    $copy = $site['copy'] ?? \App\Support\SiteSettings::copyDefaults();
    $defaultMode = ($site['appearance']['default_mode'] ?? 'dark') === 'light' ? 'light' : 'dark';
    $patternEnabled = (bool) ($site['appearance']['pattern'] ?? true);
    $defaultPaper = $defaultMode === 'light'
        ? ($site['theme_light']['paper'] ?? '#fdfaf6')
        : ($site['theme']['paper'] ?? '#111116');
    $initialThemeLabel = $defaultMode === 'light' ? $copy['global']['theme_to_dark'] : $copy['global']['theme_to_light'];
    $initialModeLabel = $defaultMode === 'light' ? $copy['global']['theme_mode_dark'] : $copy['global']['theme_mode_light'];
@endphp
<html lang="id" data-theme="{{ $defaultMode }}" data-default-theme="{{ $defaultMode }}" data-pattern="{{ $patternEnabled ? 'on' : 'off' }}" data-theme-to-light="{{ $copy['global']['theme_to_light'] }}" data-theme-to-dark="{{ $copy['global']['theme_to_dark'] }}" data-theme-mode-light="{{ $copy['global']['theme_mode_light'] }}" data-theme-mode-dark="{{ $copy['global']['theme_mode_dark'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $site['brand']['site_name'])</title>
    <meta name="description" content="@yield('meta_description', $site['brand']['tagline'].' '.$site['hero']['sentence'])">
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
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="preload" href="/fonts/manrope-500-latin-7.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/manrope-700-latin-13.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/fonts/fonts.css">
    <link rel="stylesheet" href="/css/public.css?v=9">
    @include('partials.theme')
    @stack('head')
</head>
<body class="site-body @yield('body_class')">
    <canvas class="site-topography" data-topography aria-hidden="true"></canvas>
    <a class="skip-link" href="#konten">{{ $copy['global']['skip_link'] }}</a>

    @php
        $primaryNav = [
            ['label' => $copy['global']['nav_home'], 'href' => route('home'), 'active' => request()->routeIs('home'), 'routes' => 'home'],
            ['label' => $copy['global']['nav_events'], 'href' => route('events.index'), 'active' => request()->routeIs('events.*', 'registrations.*'), 'routes' => 'events.*'],
            ['label' => $copy['global']['nav_gallery'], 'href' => route('gallery.index'), 'active' => request()->routeIs('gallery.*'), 'routes' => 'gallery.*'],
            ['label' => $copy['global']['nav_about'], 'href' => route('about'), 'active' => request()->routeIs('about'), 'routes' => 'about'],
        ];
    @endphp

    <header class="rv-nav" data-site-nav>
        <a class="rv-nav__brand" href="{{ route('home') }}" aria-label="{{ $site['brand']['site_name'] }}, ke beranda">
            @if (! empty($site['brand']['logo_url']))
                <img class="rv-nav__logo" src="{{ $site['brand']['logo_url'] }}" alt="">
            @else
                <span class="rv-nav__mark" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" focusable="false">
                        <path d="M3 9c3-4 6-4 9 0s6 4 9 0" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                        <path d="M3 15c3-4 6-4 9 0s6 4 9 0" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                    </svg>
                </span>
            @endif
            <span class="rv-nav__name">{{ $site['brand']['site_name'] }}</span>
        </a>

        <nav class="rv-nav__links" aria-label="Navigasi utama">
            @foreach ($primaryNav as $item)
                <a class="nav-link {{ $item['active'] ? 'is-active' : '' }}" href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
            @endforeach
        </nav>

        <div class="rv-nav__end">
            <button type="button" class="rv-theme-toggle" data-theme-toggle aria-label="{{ $initialThemeLabel }}" aria-pressed="{{ $defaultMode === 'light' ? 'true' : 'false' }}">
                <span class="rv-theme-toggle__sun" aria-hidden="true"><x-icon name="sun" width="18" height="18" /></span>
                <span class="rv-theme-toggle__moon" aria-hidden="true"><x-icon name="moon" width="18" height="18" /></span>
            </button>
            <a class="rv-nav__cta" href="{{ route('events.index') }}">
                {{ $copy['global']['nav_events_cta'] }}
                <x-icon name="arrow-right" width="15" height="15" />
            </a>
            <button type="button" class="rv-nav__menu-btn" data-mobile-nav-open aria-controls="site-menu" aria-label="Buka menu navigasi">
                <x-icon name="menu" width="20" height="20" />
            </button>
        </div>
    </header>

    <dialog class="rv-menu" id="site-menu" aria-label="Menu navigasi">
        <div class="rv-menu__panel">
            <div class="rv-menu__head">
                <span class="rv-menu__brand">
                    @if (! empty($site['brand']['logo_url']))
                        <img class="rv-nav__logo" src="{{ $site['brand']['logo_url'] }}" alt="">
                    @else
                        <span class="rv-nav__mark" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" focusable="false">
                                <path d="M3 9c3-4 6-4 9 0s6 4 9 0" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                                <path d="M3 15c3-4 6-4 9 0s6 4 9 0" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                            </svg>
                        </span>
                    @endif
                    <span>{{ $site['brand']['site_name'] }}</span>
                </span>
                <button type="button" class="rv-menu__close" data-mobile-nav-close aria-label="Tutup menu navigasi">
                    <x-icon name="close" width="22" height="22" />
                </button>
            </div>

            <nav class="rv-menu__links" aria-label="Menu utama seluler">
                @foreach ($primaryNav as $item)
                    <a class="rv-menu__link {{ $item['active'] ? 'is-active' : '' }}" href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif>
                        <span>{{ $item['label'] }}</span>
                        <x-icon name="arrow-right" width="22" height="22" />
                    </a>
                @endforeach
            </nav>

            <div class="rv-menu__foot">
                <button type="button" class="btn btn--outline btn--block" data-theme-toggle aria-label="{{ $initialThemeLabel }}" aria-pressed="{{ $defaultMode === 'light' ? 'true' : 'false' }}">
                    <span class="rv-theme-toggle__sun" aria-hidden="true"><x-icon name="sun" width="18" height="18" /></span>
                    <span class="rv-theme-toggle__moon" aria-hidden="true"><x-icon name="moon" width="18" height="18" /></span>
                    <span data-theme-label>{{ $initialModeLabel }}</span>
                </button>
                <a class="btn btn--primary btn--block" href="{{ route('events.index') }}">{{ $copy['global']['nav_events_cta'] }}</a>
                <p>{{ $site['brand']['tagline'] }}</p>
            </div>
        </div>
    </dialog>

    <main id="konten" class="site-main">
        @if (session('success') || session('error'))
            <div class="wrap flash-wrap">
                @include('partials.flash')
            </div>
        @endif

        @yield('content')
    </main>

    @php
        $socialNetworks = [
            'youtube' => ['label' => 'YouTube', 'icon' => 'youtube', 'base' => 'https://youtube.com/', 'prefix' => '@'],
            'instagram' => ['label' => 'Instagram', 'icon' => 'instagram', 'base' => 'https://instagram.com/', 'prefix' => ''],
            'x' => ['label' => 'X', 'icon' => 'x', 'base' => 'https://x.com/', 'prefix' => ''],
            'tiktok' => ['label' => 'TikTok', 'icon' => 'tiktok', 'base' => 'https://tiktok.com/', 'prefix' => '@'],
        ];
        $socialLinks = [];

        foreach ($socialNetworks as $key => $network) {
            $value = trim((string) ($site['contact'][$key] ?? ''));

            if ($value === '') {
                continue;
            }

            if (preg_match('#^https?://#i', $value) === 1) {
                $href = $value;
            } elseif (! str_starts_with($value, '@') && str_contains($value, '.') && ! str_contains($value, ' ')) {
                $href = 'https://'.ltrim($value, '/');
            } else {
                $href = $network['base'].$network['prefix'].ltrim($value, '@');
            }

            $socialLinks[] = [
                'label' => $network['label'],
                'icon' => $network['icon'],
                'value' => $value,
                'href' => $href,
            ];
        }
    @endphp

    <footer class="site-footer">
        <div class="wrap">
            <div class="rv-footer__top">
                <div class="rv-footer__brand">
                    <a class="rv-footer__logo" href="{{ route('home') }}">
                        @if (! empty($site['brand']['logo_url']))
                            <img class="rv-nav__logo" src="{{ $site['brand']['logo_url'] }}" alt="">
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
                    <p class="footer-note">{{ $site['brand']['footer_note'] }}</p>
                </div>

                <div class="rv-footer__cols">
                    <div class="footer-col">
                        <p class="footer-heading">{{ $copy['global']['footer_explore_heading'] }}</p>
                        <ul class="footer-links">
                            <li><a href="{{ route('events.index') }}">{{ $copy['global']['footer_link_schedule'] }}</a></li>
                            <li><a href="{{ route('events.index') }}#daftar-event">{{ $copy['global']['footer_link_upcoming'] }}</a></li>
                            <li><a href="{{ route('gallery.index') }}">{{ $copy['global']['footer_link_gallery'] }}</a></li>
                            <li><a href="{{ route('about') }}">{{ $copy['global']['footer_link_about'] }}</a></li>
                        </ul>
                    </div>

                    <div class="footer-col">
                        <p class="footer-heading">{{ $copy['global']['footer_contact_heading'] }}</p>
                        <ul class="footer-links">
                            @if (! empty($site['contact']['whatsapp']))
                                <li><a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $site['contact']['whatsapp']) }}" target="_blank" rel="noopener">{{ $copy['global']['footer_whatsapp_label'] }} {{ $site['contact']['whatsapp'] }}</a></li>
                            @endif
                            @if (! empty($site['contact']['email']))
                                <li><a href="mailto:{{ $site['contact']['email'] }}">{{ $site['contact']['email'] }}</a></li>
                            @endif
                            <li><a href="{{ route('about') }}#kontak">{{ $copy['global']['footer_address_link'] }}</a></li>
                            <li><a href="{{ route('member.dashboard') }}">{{ $copy['global']['footer_member_link'] }}</a></li>
                            <li><a href="{{ route('login') }}">{{ $copy['global']['footer_admin_link'] }}</a></li>
                        </ul>
                    </div>

                    <div class="footer-col footer-col--social">
                        <p class="footer-heading">{{ $copy['global']['footer_social_heading'] }}</p>
                        @if ($socialLinks !== [])
                            <ul class="footer-social" aria-label="{{ $copy['global']['footer_social_heading'] }}">
                                @foreach ($socialLinks as $social)
                                    <li>
                                        <a class="footer-social__link" href="{{ $social['href'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social['label'] }} {{ $social['value'] }}" title="{{ $social['label'] }} {{ $social['value'] }}">
                                            <x-icon :name="$social['icon']" width="19" height="19" />
                                            <span class="visually-hidden">{{ $social['label'] }} {{ $social['value'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; {{ date('Y') }} {{ $site['brand']['site_name'] }}. {{ $copy['global']['footer_rights'] }}</p>
                <details class="credits">
                    <summary>{{ $copy['global']['footer_credits_label'] }} ({{ count($photoCredits) }})</summary>
                    <ul class="credits-list">
                        @forelse ($photoCredits as $credit)
                            <li>
                                @if (! empty($credit['url']))
                                    <a href="{{ $credit['url'] }}" target="_blank" rel="noopener noreferrer">{{ $credit['title'] }}</a>
                                @else
                                    <span>{{ $credit['title'] }}</span>
                                @endif
                                <span>{{ $copy['global']['footer_credit_prefix'] }} {{ $credit['artist'] }}@if (! empty($credit['license'])), {{ $credit['license'] }}@endif</span>
                            </li>
                        @empty
                            <li>{{ $copy['global']['footer_credits_empty'] }}</li>
                        @endforelse
                    </ul>
                    <p class="credits-note">{{ $copy['global']['footer_credits_note'] }}</p>
                </details>
            </div>
        </div>
    </footer>

    <script src="/js/site.js?v=7" defer></script>
    <script src="/js/topography.js?v=2" defer></script>
    @stack('scripts')
</body>
</html>
