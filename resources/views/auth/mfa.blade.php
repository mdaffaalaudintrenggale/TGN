@extends('layouts.auth')

@section('title', 'Verifikasi Dua Langkah')

@section('content')
    <div class="auth-card__head">
        <h1>Verifikasi dua langkah</h1>
        <p>Masukkan kode 6 digit dari aplikasi autentikator (Google Authenticator, Authy, atau sejenisnya), atau gunakan kode pemulihan.</p>
    </div>

    @if ($errors->any())
        <div class="form-alert" role="alert">
            <x-icon name="alert" />
            <div>
                <p><strong>Verifikasi belum berhasil.</strong></p>
                <p>{{ $errors->first() }}</p>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('login.mfa.verify') }}" class="form">
        @csrf

        <div class="field">
            <label for="code">Kode verifikasi</label>
            <input id="code" name="code" type="text" value="{{ old('code') }}" autocomplete="one-time-code" inputmode="text" required autofocus maxlength="40" placeholder="Contoh: 123456 atau XXXX-XXXX" @error('code') aria-invalid="true" aria-describedby="code_error" @enderror>
            @error('code')<p class="field-error" id="code_error">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="btn btn--primary btn--lg btn--block">
            Verifikasi
            <x-icon name="arrow-right" width="18" height="18" />
        </button>
    </form>

    <p class="auth-switch"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
@endsection
