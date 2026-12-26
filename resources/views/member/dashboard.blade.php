@extends('layouts.public')

@php
    $memberCopy = $site['copy']['member'];
    $globalCopy = $site['copy']['global'];
@endphp

@section('title', $memberCopy['dashboard_meta_title'].' | '.$site['brand']['site_name'])
@section('meta_description', str_replace(':site', $site['brand']['site_name'], $memberCopy['dashboard_meta_description']))

@section('content')
    <section class="member-section">
        <div class="wrap">
            <nav class="breadcrumb" aria-label="Jejak navigasi">
                <a href="{{ route('home') }}">{{ $globalCopy['nav_home'] }}</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ $memberCopy['breadcrumb'] }}</span>
            </nav>

            <div class="member-grid">
                @include('member._aside')

                <div class="member-main">
                    <div class="member-head">
                        <p class="member-head__eyebrow">{{ $memberCopy['eyebrow'] }}</p>
                        <h1>{{ str_replace(':name', $user->name, $memberCopy['greeting']) }}</h1>
                        <p>{{ $memberCopy['intro'] }}</p>
                    </div>

                    <section class="card member-card member-claim" aria-labelledby="claim-title">
                        <div class="member-card__head">
                            <h2 id="claim-title">{{ $memberCopy['claim_title'] }}</h2>
                            <p>{{ $memberCopy['claim_body'] }}</p>
                        </div>

                        <form method="POST" action="{{ route('member.tickets.claim') }}" class="member-claim__form">
                            @csrf
                            <div class="member-claim__row">
                                <div class="field">
                                    <label for="claim_code">{{ $memberCopy['claim_label'] }}</label>
                                    <input id="claim_code" name="code" type="text" value="{{ old('code') }}" required maxlength="20" placeholder="GR-ABC234" autocomplete="off" spellcheck="false" @error('code') aria-invalid="true" aria-describedby="claim_code_error" @enderror>
                                </div>
                                <button type="submit" class="btn btn--primary">{{ $memberCopy['claim_submit'] }}</button>
                            </div>
                            @error('code')<p class="field-error" id="claim_code_error">{{ $message }}</p>@enderror
                        </form>
                    </section>

                    <div class="member-list-head">
                        <h2>{{ $memberCopy['list_title'] }}</h2>
                        <span class="member-list-count">{{ str_replace(':count', (string) $registrations->count(), $memberCopy['list_count']) }}</span>
                    </div>

                    @if ($registrations->isEmpty())
                        <div class="rv-empty member-empty">
                            <h3>{{ $memberCopy['empty_title'] }}</h3>
                            <p>{{ $memberCopy['empty_body'] }}</p>
                            <div class="member-empty__actions">
                                <a class="btn btn--primary" href="{{ route('events.index') }}">{{ $memberCopy['empty_events'] }}</a>
                                <a class="btn btn--outline" href="{{ route('member.profile.edit') }}">{{ $memberCopy['empty_profile'] }}</a>
                            </div>
                        </div>
                    @else
                        <div class="member-tickets">
                            @foreach ($registrations as $registration)
                                @php
                                    $event = $registration->event;
                                    $isActive = $registration->isActive();
                                    $canGpx = $event && $isActive && $event->hasGpx();
                                @endphp

                                <article class="card member-ticket">
                                    @if (! $event)
                                        <div class="member-ticket__head">
                                            <div>
                                                <h3>{{ str_replace(':code', $registration->code, $memberCopy['ticket_missing_title']) }}</h3>
                                                <p class="member-ticket__note">{{ $memberCopy['ticket_missing_note'] }}</p>
                                            </div>
                                            <span class="tag tag--muted">{{ $registration->statusLabel() }}</span>
                                        </div>
                                    @else
                                        <div class="member-ticket__head">
                                            <div>
                                                <p class="member-ticket__eyebrow">{{ $event->category }} &middot; {{ $event->starts_at->locale('id')->translatedFormat('j F Y') }}</p>
                                                <h3><a href="{{ route('events.show', $event->slug) }}">{{ $event->title }}</a></h3>
                                            </div>
                                            <span class="tag tag--{{ $registration->status === 'pending' ? 'warn' : ($registration->status === 'cancelled' ? 'muted' : 'open') }}">{{ $registration->statusLabel() }}</span>
                                        </div>

                                        <div class="member-ticket__meta">
                                            <span><x-icon name="calendar" width="16" height="16" /> {{ $event->starts_at->locale('id')->translatedFormat('l, j F Y') }}, {{ $event->starts_at->format('H.i') }} WIB</span>
                                            <span><x-icon name="map-pin" width="16" height="16" /> {{ $event->location }}, {{ $event->city }}</span>
                                            <span><x-icon name="ticket" width="16" height="16" /> {{ $memberCopy['ticket_code_label'] }} <strong class="member-ticket__code">{{ $registration->code }}</strong></span>
                                        </div>

                                        <div class="member-ticket__actions">
                                            <a class="btn btn--outline btn--sm" href="{{ route('registrations.ticket', $registration->code) }}">{{ $memberCopy['ticket_view'] }}</a>

                                            @if ($canGpx)
                                                <a class="btn btn--primary btn--sm" href="{{ route('events.gpx', ['slug' => $event->slug, 'tiket' => $registration->code]) }}">
                                                    <x-icon name="download" width="16" height="16" />
                                                    {{ $memberCopy['ticket_gpx_button'] }}
                                                </a>
                                                <span class="member-ticket__file">{{ $event->gpx_name ?: 'rute.gpx' }} &middot; {{ $event->gpxSizeLabel() }}</span>
                                            @elseif ($isActive)
                                                <span class="member-ticket__note">{{ $memberCopy['ticket_gpx_missing'] }}</span>
                                            @else
                                                <span class="member-ticket__note">{{ $memberCopy['ticket_gpx_cancelled'] }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
