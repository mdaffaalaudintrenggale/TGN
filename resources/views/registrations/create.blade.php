@extends('layouts.public')

@section('title', $site['copy']['registration']['meta_title_prefix'].' '.$event->title.' | '.$site['brand']['site_name'])
@section('meta_description', str_replace([':event', ':site'], [$event->title, $site['brand']['site_name']], $site['copy']['registration']['meta_description_template']))

@section('content')
    @php
        $copy = $site['copy'];
        $globalCopy = $copy['global'];
        $regCopy = $copy['registration'];
    @endphp

    <section class="reg-section">
        <div class="container">
            <nav class="breadcrumb" aria-label="Jejak navigasi">
                <a href="{{ route('home') }}">{{ $globalCopy['nav_home'] }}</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('events.index') }}">{{ $globalCopy['nav_events'] }}</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('events.show', $event->slug) }}">{{ $event->title }}</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ $regCopy['crumb_register'] }}</span>
            </nav>

            <div class="reg-grid">
                <aside class="reg-aside tile" aria-label="Ringkasan event">
                    <div class="reg-aside__head">
                        <span class="tag">{{ $event->category }}</span>
                        <span class="tag tag--open">{{ $event->registrationStateLabel() }}</span>
                    </div>

                    <h1>{{ $event->title }}</h1>
                    <p class="reg-aside__excerpt">{{ $event->excerpt }}</p>

                    <figure class="reg-aside__poster">
                        @if ($event->poster_url)
                            <img src="{{ $event->poster_url }}" alt="Poster {{ $event->title }}" width="800" height="600" loading="lazy" decoding="async">
                        @endif
                    </figure>

                    <dl class="reg-facts">
                        <div>
                            <dt><x-icon name="calendar" width="16" height="16" /> Tanggal</dt>
                            <dd>{{ $event->starts_at->locale('id')->translatedFormat('l, j F Y') }}</dd>
                        </div>
                        <div>
                            <dt><x-icon name="clock" width="16" height="16" /> Waktu</dt>
                            <dd>{{ $event->starts_at->format('H.i') }} WIB</dd>
                        </div>
                        <div>
                            <dt><x-icon name="map-pin" width="16" height="16" /> Titik kumpul</dt>
                            <dd>{{ $event->location }}, {{ $event->city }}</dd>
                        </div>
                        <div>
                            <dt><x-icon name="users" width="16" height="16" /> {{ $regCopy['aside_seats'] }}</dt>
                            <dd>{{ $event->remainingSeats() }} dari {{ $event->quota }}</dd>
                        </div>
                        <div>
                            <dt><x-icon name="ticket" width="16" height="16" /> Biaya</dt>
                            <dd class="reg-facts__price">{{ $event->priceLabel() }}</dd>
                        </div>
                    </dl>

                    <a class="text-link" href="{{ route('events.show', $event->slug) }}">{{ $regCopy['back_to_event'] }}</a>
                </aside>

                <div class="card form-card">
                    <div class="form-card__head">
                        <h2>{{ $regCopy['form_title'] }}</h2>
                        <p>{{ $regCopy['form_intro'] }}</p>
                    </div>

                    @if ($errors->any())
                        <div class="form-alert" role="alert">
                            <x-icon name="alert" />
                            <div>
                                <p><strong>{{ str_replace(':count', (string) $errors->count(), $regCopy['error_title']) }}</strong></p>
                                <p>{{ $regCopy['error_hint'] }}</p>
                            </div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('registrations.store', $event->slug) }}" class="form" novalidate>
                        @csrf

                        <fieldset class="form-fieldset">
                            <legend>{{ $regCopy['runner_legend'] }}</legend>

                            <div class="form-row">
                                <div class="field">
                                    <label for="full_name">Nama lengkap</label>
                                    <input id="full_name" name="full_name" type="text" value="{{ old('full_name') }}" autocomplete="name" required minlength="3" maxlength="100" placeholder="Contoh: Raka Pratama" @error('full_name') aria-invalid="true" aria-describedby="full_name_error" @enderror>
                                    @error('full_name')<p class="field-error" id="full_name_error">{{ $message }}</p>@enderror
                                </div>

                                <div class="field">
                                    <label for="email">Email aktif</label>
                                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required maxlength="150" placeholder="nama@email.com" @error('email') aria-invalid="true" aria-describedby="email_error" @enderror>
                                    @error('email')<p class="field-error" id="email_error">{{ $message }}</p>@else<p class="field-hint">{{ $regCopy['email_hint'] }}</p>@enderror
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="field">
                                    <label for="phone">Nomor WhatsApp</label>
                                    <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel" required placeholder="081234567890" @error('phone') aria-invalid="true" aria-describedby="phone_error" @enderror>
                                    @error('phone')<p class="field-error" id="phone_error">{{ $message }}</p>@else<p class="field-hint">{{ $regCopy['phone_hint'] }}</p>@enderror
                                </div>

                                <div class="field">
                                    <label for="gender">Gender</label>
                                    <select id="gender" name="gender" required @error('gender') aria-invalid="true" aria-describedby="gender_error" @enderror>
                                        <option value="" disabled @selected(old('gender') === null || old('gender') === '')>Pilih gender</option>
                                        <option value="Perempuan" @selected(old('gender') === 'Perempuan')>Perempuan</option>
                                        <option value="Laki-laki" @selected(old('gender') === 'Laki-laki')>Laki-laki</option>
                                    </select>
                                    @error('gender')<p class="field-error" id="gender_error">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div class="form-row form-row--three">
                                <div class="field">
                                    <label for="birth_date">Tanggal lahir <span class="optional">(opsional)</span></label>
                                    <input id="birth_date" name="birth_date" type="date" value="{{ old('birth_date') }}" max="{{ now()->subDay()->format('Y-m-d') }}" @error('birth_date') aria-invalid="true" aria-describedby="birth_date_error" @enderror>
                                    @error('birth_date')<p class="field-error" id="birth_date_error">{{ $message }}</p>@enderror
                                </div>

                                <div class="field">
                                    <label for="category">Kategori lari</label>
                                    <select id="category" name="category" required @error('category') aria-invalid="true" aria-describedby="category_error" @enderror>
                                        @foreach ($event->categoryOptions() as $option)
                                            <option value="{{ $option }}" @selected(old('category', $event->categoryOptions()[0] ?? '') === $option)>{{ $option }}</option>
                                        @endforeach
                                    </select>
                                    @error('category')<p class="field-error" id="category_error">{{ $message }}</p>@enderror
                                </div>

                                <div class="field">
                                    <label for="jersey_size">Ukuran jersey</label>
                                    <select id="jersey_size" name="jersey_size" required @error('jersey_size') aria-invalid="true" aria-describedby="jersey_size_error" @enderror>
                                        <option value="" disabled @selected(old('jersey_size') === null || old('jersey_size') === '')>Pilih ukuran jersey</option>
                                        @foreach (['S', 'M', 'L', 'XL', 'XXL', '3XL'] as $size)
                                            <option value="{{ $size }}" @selected(old('jersey_size') === $size)>{{ $size }}</option>
                                        @endforeach
                                    </select>
                                    @error('jersey_size')<p class="field-error" id="jersey_size_error">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </fieldset>

                        <fieldset class="form-fieldset">
                            <legend>{{ $regCopy['emergency_legend'] }}</legend>

                            <div class="form-row">
                                <div class="field">
                                    <label for="emergency_name">Nama kontak darurat</label>
                                    <input id="emergency_name" name="emergency_name" type="text" value="{{ old('emergency_name') }}" required minlength="3" maxlength="100" placeholder="Nama keluarga atau teman" @error('emergency_name') aria-invalid="true" aria-describedby="emergency_name_error" @enderror>
                                    @error('emergency_name')<p class="field-error" id="emergency_name_error">{{ $message }}</p>@enderror
                                </div>

                                <div class="field">
                                    <label for="emergency_phone">Nomor kontak darurat</label>
                                    <input id="emergency_phone" name="emergency_phone" type="tel" value="{{ old('emergency_phone') }}" inputmode="tel" required placeholder="081234567890" @error('emergency_phone') aria-invalid="true" aria-describedby="emergency_phone_error" @enderror>
                                    @error('emergency_phone')<p class="field-error" id="emergency_phone_error">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div class="field">
                                <label for="notes">Catatan kesehatan <span class="optional">(opsional)</span></label>
                                <textarea id="notes" name="notes" rows="3" maxlength="500" placeholder="Riwayat asma, alergi, atau hal lain yang perlu diketahui panitia" @error('notes') aria-invalid="true" aria-describedby="notes_error" @enderror>{{ old('notes') }}</textarea>
                                @error('notes')<p class="field-error" id="notes_error">{{ $message }}</p>@enderror
                            </div>
                        </fieldset>

                        <div class="field field--check">
                            <label class="check">
                                <input type="checkbox" name="terms" value="1" required @checked(old('terms')) @error('terms') aria-invalid="true" aria-describedby="terms_error" @enderror>
                                <span>{{ $regCopy['terms_label'] }}</span>
                            </label>
                            @error('terms')<p class="field-error" id="terms_error">{{ $message }}</p>@enderror
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn--primary btn--lg btn--block">
                                {{ $regCopy['submit'] }}
                                <x-icon name="arrow-right" width="18" height="18" />
                            </button>
                            <p class="form-actions__note">{{ $regCopy['submit_note'] }}</p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
