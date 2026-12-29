@extends('layouts.auth')

@php
    $authCopy = $site['copy']['auth'];
@endphp

@section('title', $authCopy['admin_meta_title'])

@section('content')
    <div class="auth-card__head">
        <h1>{{ $authCopy['admin_title'] }}</h1>
        <p>{{ $authCopy['admin_intro'] }}</p>
    </div>

    @if ($errors->any())
        <div class="form-alert" role="alert">
            <x-icon name="alert" />
            <div>
                <p><strong>{{ $authCopy['admin_error_title'] }}</strong></p>
                <p>{{ $errors->first() }}</p>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="form">
        @csrf

        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus placeholder="Email pengelola" @error('email') aria-invalid="true" aria-describedby="email_error" @enderror>
            @error('email')<p class="field-error" id="email_error">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="password">Kata sandi</label>
            <div class="password-field">
                <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="Masukkan kata sandi" @error('password') aria-invalid="true" aria-describedby="password_error" @enderror>
                <x-password-toggle target="password" />
            </div>
            @error('password')<p class="field-error" id="password_error">{{ $message }}</p>@enderror
        </div>

        <label class="check">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
            <span>Ingat saya di perangkat ini</span>
        </label>

        <button type="submit" class="btn btn--primary btn--lg btn--block">
            {{ $authCopy['admin_submit'] }}
            <x-icon name="arrow-right" width="18" height="18" />
        </button>
    </form>

    <p class="auth-switch">{{ $authCopy['admin_switch_prefix'] }} <a href="{{ route('member.login') }}">{{ $authCopy['admin_switch_link'] }}</a></p>
@endsection
