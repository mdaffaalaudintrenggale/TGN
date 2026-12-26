@extends('layouts.public')

@section('title', $site['copy']['events']['meta_title'].' | '.$site['brand']['site_name'])
@section('meta_description', $site['copy']['events']['meta_description'])
@section('body_class', 'page-events')

@section('content')
    @php
        $copy = $site['copy'];
        $eventCopy = $copy['events'];
    @endphp

    <section class="rv-page-head">
        <div class="wrap rv-page-head__grid">
            <div class="rv-page-head__copy">
                <h1 class="rv-page-head__title">
                    <span class="rv-heading__eyebrow">{{ $eventCopy['head_eyebrow'] }}</span>
                    {{ $eventCopy['head_title'] }}
                </h1>
                <p>{{ $eventCopy['head_body'] }}</p>
            </div>
            <div class="rv-page-head__stat" aria-hidden="true">
                <span class="rv-page-head__number">{{ $counts['akan-datang'] }}</span>
                <span class="rv-page-head__caption">{{ $eventCopy['stat_caption'] }}</span>
            </div>
        </div>
    </section>

    <section class="section rv-schedule" id="jadwal-lari">
        <div class="wrap">
            <div class="rv-heading rv-heading--split">
                <div>
                    <h2 class="rv-heading__title">
                        <span class="rv-heading__eyebrow">{{ $eventCopy['schedule_eyebrow'] }}</span>
                        {{ $eventCopy['schedule_title'] }}
                    </h2>
                </div>
                <p>{{ $eventCopy['schedule_body'] }}</p>
            </div>

            @if (! empty($site['schedule']))
                <div class="rv-week-grid">
                    @foreach ($site['schedule'] as $session)
                        <article class="rv-week-card">
                            <div class="rv-week-card__head">
                                <span class="rv-week-card__day">{{ $session['day'] }}</span>
                                <span class="rv-week-card__time">{{ $session['time'] }}</span>
                            </div>
                            <h3>{{ $session['type'] }}</h3>
                            <p class="rv-week-card__place">
                                <x-icon name="map-pin" width="16" height="16" />
                                {{ $session['place'] }}
                            </p>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="rv-empty">
                    <h3>{{ $eventCopy['schedule_empty_title'] }}</h3>
                    <p>{{ $eventCopy['schedule_empty_body'] }}</p>
                </div>
            @endif
        </div>
    </section>

    <section class="section rv-events" id="daftar-event">
        <div class="wrap">
            <div class="rv-heading rv-heading--split">
                <div>
                    <h2 class="rv-heading__title">
                        <span class="rv-heading__eyebrow">{{ $eventCopy['list_eyebrow'] }}</span>
                        {{ $eventCopy['list_title'] }}
                    </h2>
                </div>
                <p>{{ $eventCopy['list_body'] }}</p>
            </div>

            <div class="rv-filter">
                <div class="filter-group" role="group" aria-label="Filter waktu event">
                    @php
                        $timeFilters = [
                            'akan-datang' => $eventCopy['filter_upcoming'],
                            'sudah-berlangsung' => $eventCopy['filter_past'],
                            'semua' => $eventCopy['filter_all'],
                        ];
                    @endphp
                    @foreach ($timeFilters as $key => $label)
                        <a class="chip {{ $waktu === $key ? 'is-active' : '' }}" href="{{ route('events.index', array_filter(['waktu' => $key, 'kategori' => $kategori])) }}#daftar-event" @if ($waktu === $key) aria-current="true" @endif>
                            {{ $label }}
                            <span class="chip__count">{{ $counts[$key] }}</span>
                        </a>
                    @endforeach
                </div>

                @if ($categories->isNotEmpty())
                    <div class="filter-group filter-group--categories" role="group" aria-label="Filter kategori event">
                        <a class="chip {{ $kategori === '' ? 'is-active' : '' }}" href="{{ route('events.index', ['waktu' => $waktu]) }}#daftar-event" @if ($kategori === '') aria-current="true" @endif>{{ $eventCopy['filter_all_categories'] }}</a>
                        @foreach ($categories as $category)
                            <a class="chip {{ $kategori === $category ? 'is-active' : '' }}" href="{{ route('events.index', ['waktu' => $waktu, 'kategori' => $category]) }}#daftar-event" @if ($kategori === $category) aria-current="true" @endif>{{ $category }}</a>
                        @endforeach
                    </div>
                @endif
            </div>

            <p class="result-line" role="status">{{ $eventCopy['result_prefix'] }} {{ $events->count() }} {{ $eventCopy['result_unit'] }}{{ $kategori !== '' ? ' '.$eventCopy['result_category_prefix'].' '.$kategori : '' }}{{ $waktu === 'akan-datang' ? ' '.$eventCopy['result_upcoming_suffix'] : ($waktu === 'sudah-berlangsung' ? ' '.$eventCopy['result_past_suffix'] : '') }}.</p>

            @if ($events->isEmpty())
                <div class="rv-empty">
                    <h3>{{ $eventCopy['empty_title'] }}</h3>
                    <p>{{ $eventCopy['empty_body'] }}</p>
                    <a class="btn btn--primary" href="{{ route('events.index') }}">{{ $eventCopy['empty_cta'] }}</a>
                </div>
            @else
                <div class="event-grid">
                    @foreach ($events as $event)
                        <article class="event-card">
                            <a class="event-card__poster" href="{{ route('events.show', $event->slug) }}" aria-label="Lihat detail {{ $event->title }}">
                                @if ($event->poster_url)
                                    <img src="{{ $event->poster_url }}" alt="Poster {{ $event->title }}" width="800" height="600" loading="lazy" decoding="async">
                                @else
                                    <span class="event-card__poster-fallback" aria-hidden="true">{{ $event->starts_at->format('j') }} {{ $event->starts_at->locale('id')->translatedFormat('M') }}</span>
                                @endif
                                <span class="tag tag--{{ $event->isPast() ? 'muted' : ($event->canRegister() ? 'open' : 'warn') }} event-card__state">{{ $event->registrationStateLabel() }}</span>
                            </a>

                            <div class="event-card__body">
                                <p class="event-card__date">
                                    <x-icon name="calendar" width="16" height="16" />
                                    <span>{{ $event->starts_at->locale('id')->translatedFormat('l, j F Y') }}, {{ $event->starts_at->format('H.i') }} {{ $eventCopy['timezone'] }}</span>
                                </p>
                                <h3><a href="{{ route('events.show', $event->slug) }}">{{ $event->title }}</a></h3>
                                <p class="event-card__excerpt">{{ $event->excerpt }}</p>

                                <ul class="event-card__meta">
                                    <li><x-icon name="map-pin" width="16" height="16" /> {{ $event->location }}</li>
                                    <li><x-icon name="users" width="16" height="16" /> {{ $event->activeCount() }} {{ $eventCopy['quota_from'] }} {{ $event->quota }} {{ $eventCopy['quota_suffix'] }}</li>
                                </ul>

                                <div class="event-card__foot">
                                    <div class="event-card__price">
                                        <span>{{ $event->distance_label }}</span>
                                        <strong>{{ $event->priceLabel() }}</strong>
                                    </div>
                                    @if ($event->canRegister())
                                        <a class="btn btn--primary btn--sm" href="{{ route('registrations.create', $event->slug) }}">{{ $eventCopy['card_cta_register'] }}</a>
                                    @else
                                        <a class="btn btn--outline btn--sm" href="{{ route('events.show', $event->slug) }}">{{ $eventCopy['card_cta_detail'] }}</a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
