@extends('layouts.public')

@section('title', $site['brand']['site_name'].' | '.$site['brand']['tagline'])
@section('body_class', 'page-home')

@push('head')
    <link rel="preload" as="image" href="{{ $site['hero']['image_url'] }}" fetchpriority="high">
    @if (! empty($site['hero']['background_url']))
        <link rel="preload" as="image" href="{{ $site['hero']['background_url'] }}">
    @endif
@endpush

@section('content')
    @php
        $copy = $site['copy'];
        $homeCopy = $copy['home'];
    @endphp

    <section class="rv-hero{{ ! empty($site['hero']['background_url']) ? ' rv-hero--backdrop' : '' }}">
        @if (! empty($site['hero']['background_url']))
            <div class="rv-hero__backdrop" aria-hidden="true">
                <img src="{{ $site['hero']['background_url'] }}" alt="" width="1600" height="900" decoding="async">
            </div>
        @endif
        <div class="wrap rv-hero__grid">
            <div class="rv-hero__copy">
                <h1 class="rv-hero__title">
                    <span class="rv-hero__kicker">{{ $site['brand']['tagline'] }}</span>
                    {{ $site['hero']['title'] }}
                </h1>
                <p class="rv-hero__desc">{{ $site['hero']['sentence'] }}</p>

                <div class="rv-hero__actions">
                    <a class="btn btn--primary btn--lg" href="{{ $nextEvent ? route('registrations.create', $nextEvent->slug) : route('events.index') }}">
                        {{ $homeCopy['hero_cta_primary'] }}
                        <x-icon name="arrow-right" width="18" height="18" />
                    </a>
                    <a class="rv-link" href="{{ route('events.index') }}#jadwal-lari">
                        {{ $homeCopy['hero_cta_secondary'] }}
                        <x-icon name="arrow-right" width="16" height="16" />
                    </a>
                </div>
            </div>

            <div class="rv-hero__visual">
                <div class="rv-hero__art" data-kind="route-map">
                    <img class="rv-hero__art-photo" src="{{ $site['hero']['image_url'] }}" alt="{{ $site['hero']['image_alt'] }}" width="1280" height="720" fetchpriority="high" decoding="async">

                    <svg class="rv-hero__track" viewBox="0 0 560 560" fill="none" role="img" aria-label="Peta rute lari" focusable="false">
                        <defs>
                            <linearGradient id="rvTrackGrad" x1="64" y1="64" x2="500" y2="496" gradientUnits="userSpaceOnUse">
                                <stop offset="0" class="rv-track-stop-a" />
                                <stop offset="0.52" class="rv-track-stop-b" />
                                <stop offset="1" class="rv-track-stop-c" />
                            </linearGradient>
                            <radialGradient id="rvTrackGlow" cx="0.5" cy="0.5" r="0.5">
                                <stop offset="0" class="rv-track-glow-a" />
                                <stop offset="1" class="rv-track-glow-b" />
                            </radialGradient>
                        </defs>

                        <circle cx="296" cy="276" r="236" fill="url(#rvTrackGlow)" />
                        <g transform="rotate(-24 280 280)">
                            <ellipse cx="280" cy="280" rx="206" ry="142" stroke="url(#rvTrackGrad)" stroke-width="58" opacity="0.46" />
                            <ellipse cx="280" cy="280" rx="236" ry="172" stroke="url(#rvTrackGrad)" stroke-width="2" opacity="0.86" />
                            <ellipse cx="280" cy="280" rx="222" ry="158" stroke="url(#rvTrackGrad)" stroke-width="1.5" opacity="0.56" />
                            <ellipse cx="280" cy="280" rx="190" ry="126" stroke="url(#rvTrackGrad)" stroke-width="1.5" opacity="0.56" />
                            <ellipse cx="280" cy="280" rx="176" ry="112" stroke="url(#rvTrackGrad)" stroke-width="2" opacity="0.86" />
                        </g>
                        <path d="M74 366C134 296 184 424 246 356C306 290 356 410 420 342C456 302 482 294 508 318" stroke="url(#rvTrackGrad)" stroke-width="12" stroke-linecap="round" opacity="0.92" />
                        <path d="M74 366C134 296 184 424 246 356C306 290 356 410 420 342C456 302 482 294 508 318" stroke="url(#rvTrackGrad)" stroke-width="2.5" stroke-linecap="round" opacity="0.7" />
                    </svg>

                    <div class="rv-hero__art-top">
                        <span class="rv-hero__art-brand">{{ $site['brand']['site_name'] }}</span>
                        <span class="rv-hero__art-pill">{{ $homeCopy['hero_art_badge'] }}</span>
                    </div>

                    <span class="rv-hero__art-foot">{{ $homeCopy['hero_art_note'] }}</span>

                    @if ($nextEvent)
                        <article class="rv-ticket" aria-label="{{ $homeCopy['ticket_label'] }}">
                            <header class="rv-ticket__top">
                                <span class="rv-ticket__icon" aria-hidden="true">
                                    <x-icon name="flag" width="14" height="14" />
                                </span>
                                <span class="rv-ticket__status">{{ $homeCopy['ticket_label'] }}</span>
                                <span class="tag tag--{{ $nextEvent->canRegister() ? 'open' : 'muted' }}">{{ $nextEvent->registrationStateLabel() }}</span>
                            </header>

                            <div class="rv-ticket__body">
                                <span class="rv-ticket__caption">{{ $homeCopy['ticket_caption'] }}</span>
                                <a class="rv-ticket__title" href="{{ route('events.show', $nextEvent->slug) }}">{{ $nextEvent->title }}</a>

                                <div class="rv-ticket__chips">
                                    <span>{{ $nextEvent->starts_at->locale('id')->translatedFormat('D, j M') }}</span>
                                    <span>{{ $nextEvent->starts_at->format('H.i') }} WIB</span>
                                </div>
                            </div>

                            <footer class="rv-ticket__foot">
                                <span class="rv-ticket__place">
                                    <x-icon name="map-pin" width="14" height="14" />
                                    {{ $nextEvent->location }}
                                </span>
                                <span class="rv-ticket__price">{{ $nextEvent->priceLabel() }}</span>
                            </footer>
                        </article>
                    @else
                        <article class="rv-ticket" aria-label="{{ $homeCopy['ticket_label'] }}">
                            <header class="rv-ticket__top">
                                <span class="rv-ticket__icon" aria-hidden="true">
                                    <x-icon name="flag" width="14" height="14" />
                                </span>
                                <span class="rv-ticket__status">{{ $homeCopy['ticket_label'] }}</span>
                            </header>
                            <div class="rv-ticket__body">
                                <span class="rv-ticket__caption">{{ $homeCopy['ticket_caption'] }}</span>
                                <p class="rv-ticket__title">{{ $homeCopy['ticket_empty_title'] }}</p>
                                <p class="rv-ticket__empty">{{ $homeCopy['ticket_empty_body'] }}</p>
                            </div>
                        </article>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="section rv-purpose" id="visi-misi">
        <div class="wrap">
            <header class="rv-heading">
                <h2 class="rv-heading__title">
                    <span class="rv-heading__eyebrow">{{ $homeCopy['vision_eyebrow'] }}</span>
                    {{ $site['vision']['title'] }}
                </h2>
                <p>{{ $site['vision']['body'] }}</p>
            </header>

            @if (! empty($site['mission']))
                <div class="rv-mission-head">
                    <p class="rv-heading__eyebrow">{{ $homeCopy['mission_eyebrow'] }}</p>
                </div>

                <div class="rv-steps">
                    @foreach ($site['mission'] as $item)
                        <article class="rv-step">
                            <span class="rv-step__number">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }} /</span>
                            <h3>{{ $item['title'] }}</h3>
                            <p>{{ $item['body'] }}</p>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="section rv-about" id="about-us">
        <div class="wrap rv-about__grid">
            <div class="rv-about__copy">
                <h2 class="rv-heading__title">
                    <span class="rv-heading__eyebrow">{{ $homeCopy['about_eyebrow'] }}</span>
                    {{ $site['about']['title'] }}
                </h2>
                @php
                    $aboutParagraphs = preg_split('/\R\R+/', trim($site['about']['body'])) ?: [];
                @endphp
                @if (! empty($aboutParagraphs[0]))
                    <p>{{ $aboutParagraphs[0] }}</p>
                @endif
                <a class="rv-link" href="{{ route('about') }}">
                    {{ $homeCopy['about_link'] }}
                    <x-icon name="arrow-right" width="16" height="16" />
                </a>
            </div>

            <figure class="rv-about__media">
                <img src="{{ $site['about']['image_url'] }}" alt="{{ $site['about']['image_alt'] }}" width="1600" height="1034" loading="lazy" decoding="async">
                <figcaption>
                    <span class="rv-about__badge">
                        <x-icon name="users" width="16" height="16" />
                        {{ $homeCopy['about_badge'] }}
                    </span>
                </figcaption>
            </figure>
        </div>
    </section>

    @php
        $homeGpx = $site['home_gpx'] ?? [];
        $hasHomeGpx = filled($homeGpx['gpx_disk'] ?? null) && filled($homeGpx['gpx_path'] ?? null);
    @endphp

    @if ($hasHomeGpx)
        <section class="section rv-route" id="rute-gpx">
            <div class="wrap rv-route__grid">
                <div class="rv-route__copy">
                    <h2 class="rv-heading__title">
                        @if (! empty($homeGpx['eyebrow']))
                            <span class="rv-heading__eyebrow">{{ $homeGpx['eyebrow'] }}</span>
                        @endif
                        {{ $homeGpx['title'] }}
                    </h2>
                    <p>{{ $homeGpx['body'] }}</p>

                    <div class="rv-route__actions">
                        <a class="btn btn--primary btn--lg" href="{{ route('home.gpx') }}">
                            <x-icon name="download" width="18" height="18" />
                            {{ $homeGpx['download_label'] }}
                        </a>
                        @if (! empty($homeGpx['maps_url']))
                            <a class="btn btn--outline btn--lg" href="{{ $homeGpx['maps_url'] }}" target="_blank" rel="noopener">
                                <x-icon name="map-pin" width="18" height="18" />
                                {{ $homeGpx['maps_label'] }}
                                <x-icon name="external" width="15" height="15" />
                            </a>
                        @endif
                    </div>

                    <p class="rv-route__file">Berkas GPX: <strong>{{ ($homeGpx['gpx_name'] ?? '') ?: 'rute.gpx' }}</strong></p>
                </div>

                <div class="rv-route__card">
                    @php
                        $homeGpxPreview = is_array($homeGpx['gpx_preview'] ?? null) ? $homeGpx['gpx_preview'] : [];
                        $homeGpxPoints = collect($homeGpxPreview['points'] ?? [])
                            ->filter(fn ($point): bool => is_array($point) && count($point) >= 2 && is_numeric($point[0] ?? null) && is_numeric($point[1] ?? null))
                            ->map(fn ($point): string => number_format((float) $point[0], 1, '.', '').','.number_format((float) $point[1], 1, '.', ''))
                            ->implode(' ');
                    @endphp

                    @if ($homeGpxPoints !== '')
                        <div class="gpx-preview">
                            <svg viewBox="0 0 320 180" role="img" aria-label="Pratinjau rute GPX {{ $homeGpx['title'] }}" preserveAspectRatio="xMidYMid meet">
                                <polyline points="{{ $homeGpxPoints }}" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <div class="gpx-preview__stats">
                                <span>Jarak <strong>{{ number_format((float) ($homeGpxPreview['distance_km'] ?? 0), 2, ',', '.') }} km</strong></span>
                                @if (isset($homeGpxPreview['elevation_gain_m']))
                                    <span>Naik elevasi <strong>{{ number_format((int) $homeGpxPreview['elevation_gain_m'], 0, ',', '.') }} m</strong></span>
                                @endif
                                <span><strong>{{ number_format((int) ($homeGpxPreview['point_count'] ?? 0), 0, ',', '.') }}</strong> titik rute</span>
                            </div>
                        </div>
                    @else
                        <p class="rv-route__empty">Pratinjau rute belum tersedia. Unduh berkas GPX untuk membukanya di aplikasi navigasi.</p>
                    @endif
                </div>
            </div>
        </section>
    @endif

    @if ($photos->isNotEmpty())
        <section class="section rv-gallery">
            <div class="wrap">
                <div class="rv-heading rv-heading--split">
                    <div>
                        <h2 class="rv-heading__title">
                            <span class="rv-heading__eyebrow">{{ $homeCopy['gallery_eyebrow'] }}</span>
                            {{ $homeCopy['gallery_title'] }}
                        </h2>
                    </div>
                    <a class="rv-link" href="{{ route('gallery.index') }}">
                        {{ $homeCopy['gallery_link'] }}
                        <x-icon name="arrow-right" width="16" height="16" />
                    </a>
                </div>

                <div class="rv-bento">
                    @foreach ($photos as $photo)
                        <figure class="rv-bento__item rv-bento__item--{{ $loop->iteration }}">
                            <a class="rv-bento__link" href="{{ route('gallery.index', ['album' => $photo->album]) }}" aria-label="Lihat album {{ $photo->album }}: {{ $photo->title }}">
                                <img src="{{ $photo->image_url }}" alt="{{ $photo->title }}" width="{{ $photo->width ?? 1600 }}" height="{{ $photo->height ?? 1067 }}" loading="lazy" decoding="async">
                                <span class="rv-bento__zoom" aria-hidden="true">
                                    <x-icon name="image" width="18" height="18" />
                                </span>
                            </a>
                            <figcaption>{{ $photo->title }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section rv-faq" id="faq">
        <div class="wrap rv-faq__grid">
            <div class="rv-faq__intro">
                <h2 class="rv-heading__title">
                    <span class="rv-heading__eyebrow">{{ $homeCopy['faq_eyebrow'] }}</span>
                    {{ $homeCopy['faq_title'] }}
                </h2>
                <p>{{ $homeCopy['faq_intro'] }}</p>
                @if (! empty($site['contact']['whatsapp']))
                    <a class="btn btn--outline" href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $site['contact']['whatsapp']) }}" target="_blank" rel="noopener">
                        {{ $homeCopy['faq_cta'] }}
                        <x-icon name="external" width="16" height="16" />
                    </a>
                @endif
            </div>

            <div class="rv-faq__list">
                @foreach ($site['faq'] as $item)
                    <details class="rv-faq__item">
                        <summary>
                            <span>{{ $item['question'] }}</span>
                            <x-icon name="chevron-down" width="20" height="20" />
                        </summary>
                        <p>{{ $item['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    <section class="rv-closing">
        <div class="wrap">
            <div class="rv-closing__panel">
                <div class="rv-closing__copy">
                    <h2 class="rv-heading__title">
                        <span class="rv-heading__eyebrow">{{ $homeCopy['closing_eyebrow'] }}</span>
                        {{ $homeCopy['closing_title'] }}
                    </h2>
                    <p>{{ $homeCopy['closing_body'] }}</p>
                </div>
                <div class="rv-closing__actions">
                    <a class="btn btn--primary btn--lg" href="{{ route('events.index') }}">
                        {{ $homeCopy['closing_primary'] }}
                        <x-icon name="arrow-right" width="18" height="18" />
                    </a>
                    <a class="btn btn--outline btn--lg" href="{{ route('about') }}">{{ $homeCopy['closing_secondary'] }}</a>
                </div>
            </div>
        </div>
    </section>
@endsection
