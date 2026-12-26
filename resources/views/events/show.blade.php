@extends('layouts.public')

@section('title', $event->title.' | '.$site['brand']['site_name'])
@section('meta_description', \Illuminate\Support\Str::limit($event->excerpt, 150))

@section('content')
    @php
        $copy = $site['copy'];
        $detail = $copy['event_detail'];
        $gpxFileLabel = $event->gpx_name ?: 'rute.gpx';
        $gpxBodyText = str_replace([':file', ':size'], [$gpxFileLabel, $event->gpxSizeLabel()], $detail['gpx_body']);
    @endphp

    <section class="event-hero">
        <div class="container">
            <nav class="breadcrumb" aria-label="Jejak navigasi">
                <a href="{{ route('home') }}">{{ $copy['global']['nav_home'] }}</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('events.index') }}">{{ $copy['global']['nav_events'] }}</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ $event->title }}</span>
            </nav>

            <div class="event-hero__grid">
                <figure class="event-hero__poster">
                    @if ($event->poster_url)
                        <img src="{{ $event->poster_url }}" alt="Poster {{ $event->title }}" width="900" height="675" fetchpriority="high" decoding="async">
                    @else
                        <span class="event-hero__poster-fallback" aria-hidden="true">{{ $event->starts_at->format('j') }} {{ $event->starts_at->locale('id')->translatedFormat('M') }}</span>
                    @endif
                </figure>

                <div class="event-hero__copy">
                    <h1>{{ $event->title }}</h1>

                    <div class="tag-row">
                        <span class="tag">{{ $event->category }}</span>
                        <span class="tag tag--{{ $event->isPast() ? 'muted' : ($event->canRegister() ? 'open' : 'warn') }}">{{ $event->registrationStateLabel() }}</span>
                    </div>

                    <p class="event-hero__excerpt">{{ $event->excerpt }}</p>

                    <dl class="fact-grid">
                        <div>
                            <dt><x-icon name="calendar" width="16" height="16" /> {{ $detail['fact_date'] }}</dt>
                            <dd>{{ $event->starts_at->locale('id')->translatedFormat('l, j F Y') }}</dd>
                        </div>
                        <div>
                            <dt><x-icon name="clock" width="16" height="16" /> {{ $detail['fact_time'] }}</dt>
                            <dd>{{ $event->starts_at->format('H.i') }}@if ($event->ends_at) {{ $detail['time_range'] }} {{ $event->ends_at->format('H.i') }}@endif {{ $detail['timezone'] }}</dd>
                        </div>
                        <div>
                            <dt><x-icon name="map-pin" width="16" height="16" /> {{ $detail['fact_location'] }}</dt>
                            <dd>{{ $event->location }}, {{ $event->city }}</dd>
                        </div>
                        <div>
                            <dt><x-icon name="flag" width="16" height="16" /> {{ $detail['fact_distance'] }}</dt>
                            <dd>{{ $event->distance_label }}</dd>
                        </div>
                        <div>
                            <dt><x-icon name="ticket" width="16" height="16" /> {{ $detail['fact_price'] }}</dt>
                            <dd>{{ $event->priceLabel() }}</dd>
                        </div>
                        <div>
                            <dt><x-icon name="users" width="16" height="16" /> {{ $detail['fact_quota'] }}</dt>
                            <dd>{{ $event->activeCount() }} {{ $detail['quota_from'] }} {{ $event->quota }} {{ $detail['quota_suffix'] }}</dd>
                        </div>
                    </dl>

                    <div class="event-hero__actions">
                        @if ($event->canRegister())
                            <a class="btn btn--primary btn--lg" href="{{ route('registrations.create', $event->slug) }}">
                                {{ $detail['cta_register'] }}
                                <x-icon name="arrow-right" width="18" height="18" />
                            </a>
                        @else
                            <span class="btn btn--disabled btn--lg" aria-disabled="true">{{ $event->registrationStateLabel() }}</span>
                        @endif

                        @if ($event->maps_url)
                            <a class="btn btn--outline btn--lg" href="{{ $event->maps_url }}" target="_blank" rel="noopener">
                                {{ $detail['cta_maps'] }}
                                <x-icon name="external" width="18" height="18" />
                            </a>
                        @endif
                    </div>

                    @if ($event->canRegister())
                        <p class="event-hero__hint">{{ str_replace(':count', (string) $event->remainingSeats(), $detail['hint_open']) }}</p>
                    @elseif ($event->isPast())
                        <p class="event-hero__hint">{{ $detail['hint_past'] }}</p>
                    @else
                        <p class="event-hero__hint">{{ $detail['hint_closed'] }}</p>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="section section--event-detail">
        <div class="container event-detail-grid">
            <div class="event-detail__main">
                <h2>{{ $detail['about_title'] }}</h2>
                @foreach (preg_split('/\R\R+/', trim($event->description)) as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach

                @if (! empty($event->highlights))
                    <h3>{{ $detail['highlights_title'] }}</h3>
                    <ul class="check-list">
                        @foreach ($event->highlights as $highlight)
                            <li><x-icon name="check" width="18" height="18" /> <span>{{ $highlight }}</span></li>
                        @endforeach
                    </ul>
                @endif

                @if ($event->galleryPhotos->isNotEmpty())
                    <h3>{{ $detail['gallery_title'] }}</h3>
                    <div class="event-detail__photos">
                        @foreach ($event->galleryPhotos as $photo)
                            <figure>
                                <a href="{{ route('gallery.index', ['album' => $photo->album]) }}" aria-label="Lihat album {{ $photo->album }}">
                                    <img src="{{ $photo->image_url }}" alt="{{ $photo->title }}" width="{{ $photo->width ?? 1600 }}" height="{{ $photo->height ?? 1067 }}" loading="lazy" decoding="async">
                                </a>
                                <figcaption>{{ $photo->title }}</figcaption>
                            </figure>
                        @endforeach
                    </div>
                @endif
            </div>

            <aside class="event-detail__aside" aria-label="Informasi tambahan event">
                @if ($event->hasGpx())
                    <div class="gpx-card tile">
                        <p class="gpx-card__eyebrow"><x-icon name="flag" width="16" height="16" /> {{ $detail['gpx_eyebrow'] }}</p>
                        <h2>{{ $detail['gpx_title'] }}</h2>
                        <p>{{ $gpxBodyText }}</p>

                        @php
                            $gpxPreview = is_array($event->gpx_preview) ? $event->gpx_preview : [];
                            $gpxPoints = collect($gpxPreview['points'] ?? [])
                                ->filter(fn ($point): bool => is_array($point) && count($point) >= 2 && is_numeric($point[0] ?? null) && is_numeric($point[1] ?? null))
                                ->map(fn ($point): string => number_format((float) $point[0], 1, '.', '').','.number_format((float) $point[1], 1, '.', ''))
                                ->implode(' ');
                        @endphp

                        @if ($gpxPoints !== '')
                            <div class="gpx-preview">
                                <svg viewBox="0 0 320 180" role="img" aria-label="Pratinjau rute GPX {{ $event->title }}" preserveAspectRatio="xMidYMid meet">
                                    <polyline points="{{ $gpxPoints }}" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <div class="gpx-preview__stats">
                                    <span>{{ $detail['gpx_stat_distance'] }} <strong>{{ number_format((float) ($gpxPreview['distance_km'] ?? 0), 2, ',', '.') }} km</strong></span>
                                    @if (isset($gpxPreview['elevation_gain_m']))
                                        <span>{{ $detail['gpx_stat_elevation'] }} <strong>{{ number_format((int) $gpxPreview['elevation_gain_m'], 0, ',', '.') }} m</strong></span>
                                    @endif
                                    <span><strong>{{ number_format((int) ($gpxPreview['point_count'] ?? 0), 0, ',', '.') }}</strong> {{ $detail['gpx_stat_points'] }}</span>
                                </div>
                            </div>
                        @endif

                        @if ($canDownloadGpx)
                            <a class="btn btn--primary btn--block" href="{{ route('events.gpx', $event->slug) }}">
                                <x-icon name="download" width="18" height="18" />
                                {{ $detail['gpx_button'] }}
                            </a>
                            <p class="gpx-card__note">{{ $detail['gpx_note_active'] }}</p>
                        @elseif (auth()->check())
                            <a class="btn btn--outline btn--block" href="{{ route('member.dashboard') }}">{{ $detail['gpx_button_link'] }}</a>
                            <p class="gpx-card__note">{{ $detail['gpx_note_linked'] }}</p>
                        @else
                            <a class="btn btn--outline btn--block" href="{{ route('member.login') }}">{{ $detail['gpx_button_login'] }}</a>
                            <p class="gpx-card__note">{{ $detail['gpx_note_guest'] }}</p>
                        @endif
                    </div>
                @endif

                @if (! empty($event->rundown))
                    <div class="rundown tile">
                        <h2>{{ $detail['rundown_title'] }}</h2>
                        <ol class="rundown-list">
                            @foreach ($event->rundown as $row)
                                <li>
                                    <time>{{ $row['time'] }}</time>
                                    <span>{{ $row['activity'] }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif

                <div class="aside-card tile">
                    <h2>{{ $detail['help_title'] }}</h2>
                    <p>{{ $detail['help_body'] }}</p>
                    @if (! empty($site['contact']['whatsapp']))
                        <a class="btn btn--outline btn--block" href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $site['contact']['whatsapp']) }}" target="_blank" rel="noopener">{{ $detail['help_button'] }}</a>
                    @endif
                    @if (! empty($site['contact']['email']))
                        <p class="aside-card__small">{{ $detail['help_email_prefix'] }} <a href="mailto:{{ $site['contact']['email'] }}">{{ $site['contact']['email'] }}</a></p>
                    @endif
                </div>
            </aside>
        </div>
    </section>

    @if ($otherEvents->isNotEmpty())
        <section class="section section--other">
            <div class="container">
                <div class="section-head section-head--split">
                    <h2>{{ $detail['other_title'] }}</h2>
                    <a class="text-link" href="{{ route('events.index') }}">{{ $detail['other_link'] }}</a>
                </div>

                <div class="other-grid">
                    @foreach ($otherEvents as $other)
                        <article class="other-card tile">
                            <p class="other-card__date">{{ $other->starts_at->locale('id')->translatedFormat('l, j F') }}, {{ $other->starts_at->format('H.i') }} {{ $detail['timezone'] }}</p>
                            <h3><a href="{{ route('events.show', $other->slug) }}">{{ $other->title }}</a></h3>
                            <p class="other-card__place"><x-icon name="map-pin" width="16" height="16" /> {{ $other->location }}</p>
                            <div class="other-card__foot">
                                <span>{{ $other->distance_label }}, {{ $other->priceLabel() }}</span>
                                <a class="text-link" href="{{ route('events.show', $other->slug) }}">{{ $detail['other_cta'] }}</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
