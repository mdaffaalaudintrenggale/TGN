@extends('layouts.admin')

@section('title', 'Akun')
@section('heading', 'Akun')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Akun pengelola</h1>
            <p>Perbarui nama, email masuk, dan kata sandi panel admin.</p>
        </div>
    </div>

    <div class="admin-grid-account">
        <section class="panel tile">
            <div class="panel__head">
                <h2>Profil dan kata sandi</h2>
            </div>

            @if ($errors->any())
                <div class="form-alert" role="alert">
                    <x-icon name="alert" />
                    <div>
                        <p><strong>Ada {{ $errors->count() }} isian yang perlu diperbaiki.</strong></p>
                        <p>Pesan kesalahan tampil di bawah masing-masing isian.</p>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.account.update') }}" class="form">
                @csrf
                @method('PUT')

                <x-admin-form-actions sticky>
                    Simpan perubahan akun
                </x-admin-form-actions>

                <div class="form-row">
                    <div class="field">
                        <label for="name">Nama lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="80" autocomplete="name" @error('name') aria-invalid="true" aria-describedby="name_error" @enderror>
                        @error('name')<p class="field-error" id="name_error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field">
                        <label for="email">Email masuk</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="150" autocomplete="username" @error('email') aria-invalid="true" aria-describedby="email_error" @enderror>
                        @error('email')<p class="field-error" id="email_error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="form-divider">
                    <h3>Ganti kata sandi</h3>
                    <p>Kosongkan ketiga isian di bawah bila hanya ingin mengganti nama atau email.</p>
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
                    <button type="submit" class="btn btn--primary btn--lg">Simpan perubahan akun</button>
                </div>
            </form>
        </section>

        <aside class="panel tile panel--info" aria-label="Informasi akun">
            <div class="account-badge">
                <span class="admin-avatar admin-avatar--lg" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <div>
                    <p class="account-badge__name">{{ $user->name }}</p>
                    <p class="account-badge__email">{{ $user->email }}</p>
                </div>
            </div>

            <dl class="account-facts">
                <div>
                    <dt>Peran</dt>
                    <dd><span class="tag tag--open">Pengelola situs</span></dd>
                </div>
                <div>
                    <dt>Terdaftar sejak</dt>
                    <dd>{{ $user->created_at?->locale('id')->translatedFormat('j F Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt>Terakhir diperbarui</dt>
                    <dd>{{ $user->updated_at?->locale('id')->translatedFormat('j F Y, H.i') ?? '-' }}</dd>
                </div>
            </dl>

            <p class="panel__note">Gunakan kata sandi yang kuat dan tidak dipakai di layanan lain. Setelah mengganti email, gunakan email baru untuk masuk berikutnya.</p>
        </aside>
    </div>

    <section class="panel tile mfa-panel" id="mfa">
        <div class="panel__head">
            <div>
                <h2>Verifikasi dua langkah (MFA)</h2>
                <p class="panel__meta">Lindungi akun pengelola dengan kode 6 digit dari aplikasi autentikator.</p>
            </div>
            <span class="tag {{ $user->hasMfaEnabled() ? 'tag--open' : 'tag--muted' }}">{{ $user->hasMfaEnabled() ? 'MFA aktif' : ($mfaSecret ? 'Menunggu konfirmasi' : 'MFA nonaktif') }}</span>
        </div>

        @if (session('mfa_recovery_codes'))
            <div class="mfa-recovery">
                <p><strong>Simpan kode pemulihan ini sekarang.</strong> Kode ini hanya ditampilkan sekali dan masing-masing bisa dipakai satu kali bila aplikasi autentikator hilang.</p>
                <ul>
                    @foreach (session('mfa_recovery_codes') as $recoveryCode)
                        <li><code>{{ $recoveryCode }}</code></li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($user->hasMfaEnabled())
            <p class="panel__note">MFA aktif sejak {{ $user->two_factor_confirmed_at?->locale('id')->translatedFormat('j F Y, H.i') ?? '-' }}. Saat masuk, Anda akan diminta kode autentikator atau kode pemulihan. Sisa kode pemulihan: {{ count($user->two_factor_recovery_codes ?? []) }}.</p>

            <form method="POST" action="{{ route('admin.mfa.disable') }}" class="admin-form mfa-form">
                @csrf
                <div class="field">
                    <label for="mfa_disable_password">Kata sandi saat ini untuk menonaktifkan MFA</label>
                    <div class="password-field">
                        <input id="mfa_disable_password" name="current_password" type="password" autocomplete="current-password" required @error('current_password') aria-invalid="true" aria-describedby="mfa_disable_password_error" @enderror>
                        <x-password-toggle target="mfa_disable_password" />
                    </div>
                    @error('current_password')<p class="field-error" id="mfa_disable_password_error">{{ $message }}</p>@enderror
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn--outline btn--sm">Nonaktifkan MFA</button>
                </div>
            </form>
        @elseif ($mfaSecret && $mfaQrSvg)
            <div class="mfa-setup">
                <div class="mfa-setup__qr" aria-label="Kode QR autentikator">
                    {!! $mfaQrSvg !!}
                </div>
                <div class="mfa-setup__body">
                    <p>1. Pindai kode QR dengan aplikasi autentikator.</p>
                    <p>2. Atau masukkan kunci rahasia ini secara manual:</p>
                    <p class="mfa-secret"><code>{{ $mfaSecret }}</code></p>
                    <p>3. Masukkan kode 6 digit yang muncul di aplikasi untuk mengonfirmasi.</p>

                    <form method="POST" action="{{ route('admin.mfa.confirm') }}" class="admin-form mfa-form">
                        @csrf
                        <div class="field">
                            <label for="mfa_code">Kode 6 digit</label>
                            <input id="mfa_code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" required maxlength="6" pattern="[0-9]{6}" placeholder="123456" @error('code') aria-invalid="true" aria-describedby="mfa_code_error" @enderror>
                            @error('code')<p class="field-error" id="mfa_code_error">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn--primary btn--sm">Aktifkan MFA</button>
                        </div>
                    </form>
                </div>
            </div>
        @else
            <p class="panel__note">MFA belum aktif. Aktifkan untuk menambah lapisan keamanan saat masuk ke panel admin. Anda memerlukan aplikasi autentikator di ponsel.</p>
            <form method="POST" action="{{ route('admin.mfa.setup') }}" class="form-actions">
                @csrf
                <button type="submit" class="btn btn--primary btn--sm">
                    <x-icon name="shield" width="17" height="17" />
                    Aktifkan MFA
                </button>
            </form>
        @endif
    </section>
@endsection
