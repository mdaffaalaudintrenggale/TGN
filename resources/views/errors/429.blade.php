@extends('layouts.public')

@php
    $authCopy = $site['copy']['auth'];
@endphp

@section('title', 'Terlalu banyak percobaan | '.$site['brand']['site_name'])

@section('content')
    <section class="error-page">
        <div class="container error-page__inner">
            <p class="error-page__code" aria-hidden="true">429</p>
            <div class="error-page__copy">
                <h1>Terlalu banyak percobaan</h1>
                <p>Permintaan Anda dalam waktu singkat sudah mencapai batas. Silakan coba lagi dalam {{ $retryAfter }} detik.</p>
                <div class="error-page__actions">
                    <a class="btn btn--primary" href="{{ route('home') }}">{{ $authCopy['not_found_home'] }}</a>
                    <a class="btn btn--outline" href="{{ route('events.index') }}">{{ $authCopy['not_found_events'] }}</a>
                </div>
            </div>
        </div>
    </section>
@endsection
