@extends('layouts.public')

@section('title', str_replace(':code', $registration->code, $site['copy']['registration']['ticket_meta_title']).' | '.$site['brand']['site_name'])
@section('meta_description', str_replace([':event', ':code'], [$registration->event->title, $registration->code], $site['copy']['registration']['ticket_meta_description_template']))

@section('content')
    @php
        $regCopy = $site['copy']['registration'];
        $gpxFile = $registration->event->gpx_name ?: 'rute.gpx';
        $gpxTitle = str_replace(':event', $registration->event->title, $regCopy['ticket_gpx_title']);
        $gpxBody = str_replace([':file', ':size'], [$gpxFile, $registration->event->gpxSizeLabel()], $regCopy['ticket_gpx_body']);
        $pickupLocation = $registration->event->pickupLocation();
        $pickupInfo = filled($registration->event->pickup_info) ? $registration->event->pickup_info : $regCopy['ticket_pickup_fallback'];
    @endphp

    <section class="ticket-section">
        <div class="container ticket-wrap">
            @if (session('registered'))
                <div class="ticket-success" role="status">
                    <x-icon name="check" />
                    <p><strong>{{ $regCopy['ticket_success_title'] }}</strong> {{ $regCopy['ticket_success_body'] }}</p>
                </div>
            @endif

            <article class="ticket card" aria-label="Tiket pendaftaran {{ $registration->code }}">
                <header class="ticket__head">
                    <div>
                        <p class="ticket__brand">{{ $site['brand']['site_name'] }}</p>
                        <p class="ticket__kind">{{ $regCopy['ticket_kind_prefix'] }} {{ $registration->event->category }}</p>
                    </div>
                    <span class="tag tag--{{ $registration->status === 'cancelled' ? 'muted' : ($registration->status === 'pending' ? 'warn' : 'open') }}">{{ $registration->statusLabel() }}</span>
                </header>

                <div class="ticket__body">
                    <p class="ticket__event">{{ $registration->event->title }}</p>
                    <p class="ticket__when">
                        <x-icon name="calendar" width="18" height="18" />
                        <span>{{ $registration->event->starts_at->locale('id')->translatedFormat('l, j F Y') }}, {{ $registration->event->starts_at->format('H.i') }} WIB</span>
                    </p>
                    <p class="ticket__when">
                        <x-icon name="map-pin" width="18" height="18" />
                        <span>{{ $registration->event->location }}, {{ $registration->event->city }}</span>
                    </p>

                    <dl class="ticket__facts">
                        <div>
                            <dt>{{ $regCopy['ticket_runner'] }}</dt>
                            <dd>{{ $registration->full_name }}</dd>
                        </div>
                        <div>
                            <dt>{{ $regCopy['ticket_category'] }}</dt>
                            <dd>{{ $registration->category ?? $registration->event->distance_label }}</dd>
                        </div>
                        <div>
                            <dt>{{ $regCopy['ticket_jersey'] }}</dt>
                            <dd>{{ $registration->jersey_size ?? $regCopy['ticket_empty_field'] }}</dd>
                        </div>
                        <div>
                            <dt>{{ $regCopy['ticket_cost'] }}</dt>
                            <dd>{{ $registration->event->priceLabel() }}</dd>
                        </div>
                        @if ($registration->participantNumberLabel())
                            <div>
                                <dt>{{ $regCopy['ticket_participant_number'] }}</dt>
                                <dd class="ticket__number">{{ $registration->participantNumberLabel() }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt>{{ $regCopy['ticket_payment_status'] }}</dt>
                            <dd>{{ $registration->paymentStatusLabel() }}</dd>
                        </div>
                    </dl>

                    @if ($registration->isPaid() && $qrSvg)
                        <div class="ticket-qr">
                            <div class="ticket-qr__code" role="img" aria-label="QR tiket {{ $registration->code }}">
                                {!! $qrSvg !!}
                            </div>
                            <p class="ticket-qr__caption">{{ $regCopy['ticket_qr_caption'] }}</p>
                            @if ($registration->ticket_email_sent_at)
                                <p class="ticket-qr__sent">{{ $regCopy['ticket_email_sent'] }}</p>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="ticket__stub">
                    <p class="ticket__code-label">{{ $regCopy['ticket_code_label'] }}</p>
                    <p class="ticket__code" data-ticket-code>{{ $registration->code }}</p>
                    <p class="ticket__status-note">
                        @if ($registration->status === 'pending')
                            {{ $regCopy['ticket_note_pending'] }}
                        @elseif ($registration->status === 'confirmed')
                            {{ $regCopy['ticket_note_confirmed'] }}
                        @elseif ($registration->status === 'attended')
                            {{ $regCopy['ticket_note_attended'] }}
                        @else
                            {{ $regCopy['ticket_note_cancelled'] }}
                        @endif
                    </p>

                    <div class="ticket__actions">
                        @if ($registration->isAwaitingPayment())
                            <a class="btn btn--primary btn--block" href="{{ route('payment.show', $registration->code) }}">
                                <x-icon name="credit-card" width="18" height="18" />
                                <span>{{ $regCopy['ticket_pay_cta'] }}</span>
                            </a>
                        @endif
                        <button type="button" class="btn btn--{{ $registration->isAwaitingPayment() ? 'outline' : 'primary' }} btn--block" data-copy-code="{{ $registration->code }}">
                            <x-icon name="copy" width="18" height="18" />
                            <span>{{ $regCopy['ticket_copy'] }}</span>
                        </button>
                        <button type="button" class="btn btn--outline btn--block" data-print>
                            {{ $regCopy['ticket_print'] }}
                        </button>
                    </div>
                </div>
            </article>

            @if ($registration->isPaid())
                <section class="pickup-card tile" aria-labelledby="pickup-title">
                    <p class="gpx-card__eyebrow"><x-icon name="map-pin" width="16" height="16" /> {{ $regCopy['ticket_pickup_title'] }}</p>
                    <h2 id="pickup-title">{{ $regCopy['ticket_pickup_title'] }}</h2>
                    <p class="pickup-card__location"><strong>{{ $regCopy['ticket_pickup_location'] }}:</strong> {{ $pickupLocation }}</p>
                    <p class="pickup-card__info">{!! nl2br(e($pickupInfo)) !!}</p>
                </section>
            @endif

            @if ($registration->isActive() && $registration->event->hasGpx())
                <section class="gpx-card gpx-card--ticket tile" aria-labelledby="gpx-title">
                    <div class="gpx-card__body">
                        <p class="gpx-card__eyebrow"><x-icon name="flag" width="16" height="16" /> {{ $regCopy['ticket_gpx_eyebrow'] }}</p>
                        <h2 id="gpx-title">{{ $gpxTitle }}</h2>
                        <p>{{ $gpxBody }}</p>
                    </div>
                    <a class="btn btn--primary" href="{{ route('events.gpx', ['slug' => $registration->event->slug, 'tiket' => $registration->code]) }}">
                        <x-icon name="download" width="18" height="18" />
                        {{ $regCopy['ticket_gpx_button'] }}
                    </a>
                </section>
            @endif

            <div class="ticket-links">
                <a class="btn btn--outline" href="{{ route('events.show', $registration->event->slug) }}">{{ $regCopy['ticket_detail'] }}</a>
                <a class="btn btn--outline" href="{{ route('events.index') }}">{{ $regCopy['ticket_other'] }}</a>
                <a class="text-link" href="{{ route('home') }}">{{ $regCopy['ticket_home'] }}</a>
            </div>
        </div>
    </section>
@endsection
