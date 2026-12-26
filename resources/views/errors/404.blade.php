@extends('layouts.public')

@php
    $authCopy = $site['copy']['auth'];
@endphp

@section('title', $authCopy['not_found_meta_title'].' | '.$site['brand']['site_name'])

@section('content')
    <section class="error-page">
        <div class="container error-page__inner">
            <p class="error-page__code" aria-hidden="true">404</p>
            <div class="error-page__copy">
                <h1>{{ $authCopy['not_found_title'] }}</h1>
                <p>{{ $authCopy['not_found_body'] }}</p>
                <div class="error-page__actions">
                    <a class="btn btn--primary" href="{{ route('home') }}">{{ $authCopy['not_found_home'] }}</a>
                    <a class="btn btn--outline" href="{{ route('events.index') }}">{{ $authCopy['not_found_events'] }}</a>
                </div>
            </div>
        </div>
    </section>
@endsection
