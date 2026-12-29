@extends('layouts.auth')

@php
    $authCopy = $site['copy']['auth'];
@endphp

@section('title', $authCopy['register_meta_title'])
@section('meta_description', str_replace(':site', $site['brand']['site_name'], $authCopy['register_meta_description']))
@section('body_class', 'auth-body--alt')
@section('wrap_class', 'auth-wrap--alt')

@section('content')
    <div class="auth-card__head">
        <h1>{{ $authCopy['register_title'] }}</h1>
        <p>{{ $authCopy['register_intro'] }}</p>
    </div>

    @if ($errors->any())
        <div class="form-alert" role="alert">
            <x-icon name="alert" />
            <div>
                <p><strong>{{ str_replace(':count', (string) $errors->count(), $authCopy['register_error_title']) }}</strong></p>
                <p>{{ $authCopy['register_error_hint'] }}</p>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('member.register.store') }}" class="form">
        @csrf

        <div class="field">
            <label for="name">Nama lengkap</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required minlength="3" maxlength="80" placeholder="Contoh: Raka Pratama" @error('name') aria-invalid="true" aria-describedby="name_error" @enderror>
            @error('name')<p class="field-error" id="name_error">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required maxlength="150" placeholder="nama@email.com" @error('email') aria-invalid="true" aria-describedby="email_error" @enderror>
            @error('email')<p class="field-error" id="email_error">{{ $message }}</p>@else<p class="field-hint">{{ $authCopy['register_email_hint'] }}</p>@enderror
        </div>

        <div class="form-row">
            <div class="field">
                <label for="phone">Nomor WhatsApp <span class="optional">(opsional)</span></label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel" placeholder="081234567890" @error('phone') aria-invalid="true" aria-describedby="phone_error" @enderror>
                @error('phone')<p class="field-error" id="phone_error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="city">Kota / kabupaten <span class="optional">(opsional)</span></label>
                <input id="city" name="city" type="text" value="{{ old('city') }}" autocomplete="address-level2" maxlength="60" placeholder="Contoh: Bandung" @error('city') aria-invalid="true" aria-describedby="city_error" @enderror>
                @error('city')<p class="field-error" id="city_error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="form-row">
            <div class="field">
                <label for="password">Kata sandi</label>
                <div class="password-field">
                    <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" placeholder="Minimal 8 karakter" @error('password') aria-invalid="true" aria-describedby="password_error" @enderror>
                    <x-password-toggle target="password" />
                </div>
                @error('password')<p class="field-error" id="password_error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="password_confirmation">Ulangi kata sandi</label>
                <div class="password-field">
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8" placeholder="Ketik ulang kata sandi">
                    <x-password-toggle target="password_confirmation" />
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn--primary btn--lg btn--block">
            {{ $authCopy['register_submit'] }}
            <x-icon name="arrow-right" width="18" height="18" />
        </button>
    </form>

    <p class="auth-switch">{{ $authCopy['register_switch_prefix'] }} <a href="{{ route('member.login') }}">{{ $authCopy['register_switch_link'] }}</a></p>
@endsection
