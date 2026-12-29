@extends('layouts.public')

@php
    $memberCopy = $site['copy']['member'];
    $globalCopy = $site['copy']['global'];
@endphp

@section('title', $memberCopy['profile_meta_title'].' | '.$site['brand']['site_name'])
@section('meta_description', str_replace(':site', $site['brand']['site_name'], $memberCopy['profile_meta_description']))

@section('content')
    <section class="member-section">
        <div class="wrap">
            <nav class="breadcrumb" aria-label="Jejak navigasi">
                <a href="{{ route('home') }}">{{ $globalCopy['nav_home'] }}</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('member.dashboard') }}">{{ $memberCopy['breadcrumb'] }}</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ $memberCopy['profile_breadcrumb'] }}</span>
            </nav>

            <div class="member-grid">
                @include('member._aside')

                <div class="member-main">
                    <div class="member-head">
                        <p class="member-head__eyebrow">{{ $memberCopy['profile_eyebrow'] }}</p>
                        <h1>{{ $memberCopy['profile_title'] }}</h1>
                        <p>{{ $memberCopy['profile_intro'] }}</p>
                    </div>

                    <div class="card form-card">
                        <div class="form-card__head">
                            <h2>{{ $memberCopy['profile_form_title'] }}</h2>
                            <p>{{ $memberCopy['profile_form_intro'] }}</p>
                        </div>

                        @if ($errors->any())
                            <div class="form-alert" role="alert">
                                <x-icon name="alert" />
                                <div>
                                    <p><strong>{{ str_replace(':count', (string) $errors->count(), $memberCopy['profile_error_title']) }}</strong></p>
                                    <p>{{ $memberCopy['profile_error_hint'] }}</p>
                                </div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('member.profile.update') }}" class="form">
                            @csrf
                            @method('PUT')

                            <div class="form-row">
                                <div class="field">
                                    <label for="name">Nama lengkap</label>
                                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required minlength="3" maxlength="80" autocomplete="name" @error('name') aria-invalid="true" aria-describedby="name_error" @enderror>
                                    @error('name')<p class="field-error" id="name_error">{{ $message }}</p>@enderror
                                </div>

                                <div class="field">
                                    <label for="email">Email masuk</label>
                                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="150" autocomplete="username" @error('email') aria-invalid="true" aria-describedby="email_error" @enderror>
                                    @error('email')<p class="field-error" id="email_error">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="field">
                                    <label for="phone">Nomor WhatsApp <span class="optional">(opsional)</span></label>
                                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" autocomplete="tel" inputmode="tel" placeholder="081234567890" @error('phone') aria-invalid="true" aria-describedby="phone_error" @enderror>
                                    @error('phone')<p class="field-error" id="phone_error">{{ $message }}</p>@else<p class="field-hint">Boleh diawali 08, +62, atau 62.</p>@enderror
                                </div>

                                <div class="field">
                                    <label for="city">Kota / kabupaten <span class="optional">(opsional)</span></label>
                                    <input id="city" name="city" type="text" value="{{ old('city', $user->city) }}" autocomplete="address-level2" maxlength="60" placeholder="Contoh: Bandung" @error('city') aria-invalid="true" aria-describedby="city_error" @enderror>
                                    @error('city')<p class="field-error" id="city_error">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div class="form-divider">
                                <h3>{{ $memberCopy['profile_password_title'] }}</h3>
                                <p>{{ $memberCopy['profile_password_body'] }}</p>
                            </div>

                            <div class="field">
                                <label for="current_password">Kata sandi saat ini</label>
                                <div class="password-field">
                                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" placeholder="Wajib diisi bila mengganti kata sandi" @error('current_password') aria-invalid="true" aria-describedby="current_password_error" @enderror>
                                    <x-password-toggle target="current_password" />
                                </div>
                                @error('current_password')<p class="field-error" id="current_password_error">{{ $message }}</p>@enderror
                            </div>

                            <div class="form-row">
                                <div class="field">
                                    <label for="password">Kata sandi baru</label>
                                    <div class="password-field">
                                        <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" placeholder="Minimal 8 karakter" @error('password') aria-invalid="true" aria-describedby="password_error" @enderror>
                                        <x-password-toggle target="password" />
                                    </div>
                                    @error('password')<p class="field-error" id="password_error">{{ $message }}</p>@enderror
                                </div>

                                <div class="field">
                                    <label for="password_confirmation">Ulangi kata sandi baru</label>
                                    <div class="password-field">
                                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" placeholder="Ketik ulang kata sandi baru">
                                        <x-password-toggle target="password_confirmation" />
                                    </div>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn--primary btn--lg">{{ $memberCopy['profile_submit'] }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
