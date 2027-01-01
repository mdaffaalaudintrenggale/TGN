<!DOCTYPE html>
@php
    $logoScale = \App\Support\SiteSettings::logoScale($site['brand'] ?? []);
@endphp
<html lang="id" data-theme="dark" data-admin-sidebar-pinned="false" style="--brand-logo-scale: {{ $logoScale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Panel Admin') | {{ $site['brand']['site_name'] }}</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0b0d14">
    <script>
        (() => {
            try {
                const theme = localStorage.getItem('gelombang-admin-theme');
                if (theme === 'light' || theme === 'dark') {
                    document.documentElement.dataset.theme = theme;
                }
                if (localStorage.getItem('gelombang-admin-sidebar-pinned') === 'true') {
                    document.documentElement.dataset.adminSidebarPinned = 'true';
                }
            } catch (error) {}
        })();
    </script>
    @include('partials.favicon')
    <link rel="preload" href="/fonts/gabarito-800-latin-1.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/manrope-500-latin-7.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/fonts/fonts.css">
    <link rel="stylesheet" href="/css/site.css?v=6">
    <link rel="stylesheet" href="/css/admin.css?v=12">
</head>
<body class="admin-body">
    <a class="skip-link" href="#konten">Lewati ke konten</a>

    <div class="admin-shell">
        <aside class="admin-sidebar" id="admin-sidebar" aria-label="Navigasi panel admin">
            <div class="admin-sidebar__head">
                <a class="brand brand--admin admin-sidebar__brand" href="{{ route('admin.dashboard') }}" aria-label="{{ $site['brand']['site_name'] }} admin">
                    @if (! empty($site['brand']['logo_url']))
                        <img class="brand-logo" src="{{ $site['brand']['logo_url'] }}" alt="">
                    @else
                        <span class="brand-mark" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" focusable="false">
                                <path d="M3 9c3-4 6-4 9 0s6 4 9 0" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                                <path d="M3 15c3-4 6-4 9 0s6 4 9 0" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                            </svg>
                        </span>
                    @endif
                    <span class="admin-sidebar__brand-copy">
                        <span class="brand-name">{{ $site['brand']['site_name'] }}</span>
                        <span class="admin-sidebar__brand-tag">Admin panel</span>
                    </span>
                </a>
            </div>
            <p class="admin-sidebar__label">Panel pengelola</p>

            <nav class="admin-nav" aria-label="Menu admin">
                <a class="admin-nav__link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}" href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                    <span class="admin-nav__icon"><x-icon name="grid" /></span>
                    <span class="admin-nav__text">Ringkasan</span>
                </a>
                <a class="admin-nav__link {{ request()->routeIs('admin.event.*') ? 'is-active' : '' }}" href="{{ route('admin.event.index') }}" @if (request()->routeIs('admin.event.*')) aria-current="page" @endif>
                    <span class="admin-nav__icon"><x-icon name="flag" /></span>
                    <span class="admin-nav__text">Event</span>
                </a>
                <a class="admin-nav__link {{ request()->routeIs('admin.registrations.*') ? 'is-active' : '' }}" href="{{ route('admin.registrations.index') }}" @if (request()->routeIs('admin.registrations.*')) aria-current="page" @endif>
                    <span class="admin-nav__icon"><x-icon name="ticket" /></span>
                    <span class="admin-nav__text">Pendaftar</span>
                </a>
                <a class="admin-nav__link {{ request()->routeIs('admin.cancellations.*') ? 'is-active' : '' }}" href="{{ route('admin.cancellations.index') }}" @if (request()->routeIs('admin.cancellations.*')) aria-current="page" @endif>
                    <span class="admin-nav__icon"><x-icon name="ban" /></span>
                    <span class="admin-nav__text">Pembatalan tiket</span>
                </a>
                <a class="admin-nav__link {{ request()->routeIs('admin.payments.*') ? 'is-active' : '' }}" href="{{ route('admin.payments.edit') }}" @if (request()->routeIs('admin.payments.*')) aria-current="page" @endif>
                    <span class="admin-nav__icon"><x-icon name="credit-card" /></span>
                    <span class="admin-nav__text">Pembayaran</span>
                </a>
                <a class="admin-nav__link {{ request()->routeIs('admin.members.*') ? 'is-active' : '' }}" href="{{ route('admin.members.index') }}" @if (request()->routeIs('admin.members.*')) aria-current="page" @endif>
                    <span class="admin-nav__icon"><x-icon name="users" /></span>
                    <span class="admin-nav__text">Anggota</span>
                </a>
                <a class="admin-nav__link {{ request()->routeIs('admin.gallery.*') ? 'is-active' : '' }}" href="{{ route('admin.gallery.index') }}" @if (request()->routeIs('admin.gallery.*')) aria-current="page" @endif>
                    <span class="admin-nav__icon"><x-icon name="image" /></span>
                    <span class="admin-nav__text">Galeri</span>
                </a>
                <a class="admin-nav__link {{ request()->routeIs('admin.content.*') ? 'is-active' : '' }}" href="{{ route('admin.content.edit') }}" @if (request()->routeIs('admin.content.*')) aria-current="page" @endif>
                    <span class="admin-nav__icon"><x-icon name="file-text" /></span>
                    <span class="admin-nav__text">Konten situs</span>
                </a>
                <a class="admin-nav__link {{ request()->routeIs('admin.copy.*') ? 'is-active' : '' }}" href="{{ route('admin.copy.edit') }}" @if (request()->routeIs('admin.copy.*')) aria-current="page" @endif>
                    <span class="admin-nav__icon"><x-icon name="pencil" /></span>
                    <span class="admin-nav__text">Teks halaman</span>
                </a>
                <a class="admin-nav__link {{ request()->routeIs('admin.account.*') ? 'is-active' : '' }}" href="{{ route('admin.account.edit') }}" @if (request()->routeIs('admin.account.*')) aria-current="page" @endif>
                    <span class="admin-nav__icon"><x-icon name="user" /></span>
                    <span class="admin-nav__text">Akun</span>
                </a>
            </nav>

            <div class="admin-sidebar__foot">
                <a class="admin-sidebar__site-link" href="{{ route('home') }}" target="_blank" rel="noopener">
                    <x-icon name="external" />
                    <span>Lihat situs publik</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="admin-sidebar__logout">
                        <x-icon name="logout" />
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar" data-admin-topbar>
                <button type="button" class="admin-menu-toggle" data-admin-nav-toggle aria-controls="admin-sidebar" aria-expanded="false">
                    <x-icon name="menu" />
                    <span>Menu</span>
                </button>
                <div class="admin-topbar__title">
                    <span class="admin-topbar__eyebrow">Panel pengelola</span>
                    <span class="admin-topbar__title-text">@yield('heading', 'Ringkasan')</span>
                </div>
                <div class="admin-topbar__actions">
                    @yield('header_actions')
                    <button type="button" class="admin-icon-btn admin-pin-toggle" data-admin-sidebar-pin aria-pressed="false" aria-label="Sematkan sidebar" title="Sematkan sidebar agar selalu terbuka">
                        <x-icon name="pin" width="18" height="18" />
                    </button>
                    <a class="admin-icon-btn admin-topbar__site" href="{{ route('home') }}" target="_blank" rel="noopener" aria-label="Lihat situs publik" title="Lihat situs publik">
                        <x-icon name="external" width="18" height="18" />
                    </a>
                    <button type="button" class="admin-icon-btn admin-theme-toggle" data-theme-toggle aria-label="Ganti ke mode cerah" aria-pressed="false" title="Ganti mode gelap/terang">
                        <span class="admin-theme-toggle__sun" aria-hidden="true"><x-icon name="sun" width="18" height="18" /></span>
                        <span class="admin-theme-toggle__moon" aria-hidden="true"><x-icon name="moon" width="18" height="18" /></span>
                    </button>
                    <div class="admin-topbar__user">
                        <span class="admin-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'A', 0, 1)) }}</span>
                        <span class="admin-topbar__name">{{ auth()->user()->name ?? 'Admin' }}</span>
                    </div>
                </div>
            </header>

            <main id="konten" class="admin-content">
                @include('partials.flash')
                @yield('content')
            </main>
        </div>
    </div>

    <div class="admin-backdrop" data-admin-nav-close hidden></div>

    <script src="/js/site.js?v=14" defer></script>
</body>
</html>
