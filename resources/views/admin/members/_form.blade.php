@extends('layouts.admin')

@php
    $isEdit = $member->exists;
@endphp

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>{{ $isEdit ? 'Ubah anggota' : 'Tambah anggota' }}</h1>
            <p>{{ $isEdit ? 'Perbarui data akun panel anggota. Kosongkan kolom kata sandi bila tidak ingin menggantinya.' : 'Buat akun panel anggota baru. Anggota bisa langsung masuk memakai email dan kata sandi ini.' }}</p>
        </div>
        <div class="admin-page-head__actions">
            <a class="btn btn--outline" href="{{ route('admin.members.index') }}">Kembali ke daftar</a>
        </div>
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

    <form method="POST" action="{{ $isEdit ? route('admin.members.update', $member) : route('admin.members.store') }}" class="member-form">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <x-admin-form-actions :cancel-url="route('admin.members.index')" sticky>
            {{ $isEdit ? 'Simpan perubahan' : 'Simpan anggota' }}
        </x-admin-form-actions>

        <section class="panel tile">
            <div class="panel__head">
                <h2>Data anggota</h2>
            </div>

            <div class="form-grid">
                <div class="field field--wide">
                    <label for="name">Nama lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $member->name) }}" required maxlength="80" autocomplete="name" placeholder="Contoh: Raka Pratama" @error('name') aria-invalid="true" aria-describedby="name_error" @enderror>
                    @error('name')<p class="field-error" id="name_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $member->email) }}" required maxlength="150" autocomplete="email" placeholder="nama@email.com" @error('email') aria-invalid="true" aria-describedby="email_error" @enderror>
                    @error('email')<p class="field-error" id="email_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="phone">Nomor WhatsApp <span class="optional">(opsional)</span></label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $member->phone) }}" maxlength="20" autocomplete="tel" placeholder="081234567890" @error('phone') aria-invalid="true" aria-describedby="phone_error" @enderror>
                    @error('phone')<p class="field-error" id="phone_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="city">Kota <span class="optional">(opsional)</span></label>
                    <input id="city" name="city" type="text" value="{{ old('city', $member->city) }}" maxlength="60" autocomplete="address-level2" placeholder="Bandung" @error('city') aria-invalid="true" aria-describedby="city_error" @enderror>
                    @error('city')<p class="field-error" id="city_error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <h2>{{ $isEdit ? 'Ganti kata sandi' : 'Kata sandi' }}</h2>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="password">{{ $isEdit ? 'Kata sandi baru' : 'Kata sandi' }} @if ($isEdit)<span class="optional">(opsional)</span>@endif</label>
                    <div class="password-field">
                        <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" @required(! $isEdit) @error('password') aria-invalid="true" aria-describedby="password_error" @enderror>
                        <x-password-toggle target="password" />
                    </div>
                    <p class="field-hint">Minimal 8 karakter.</p>
                    @error('password')<p class="field-error" id="password_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="password_confirmation">Konfirmasi kata sandi</label>
                    <div class="password-field">
                        <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" @required(! $isEdit)>
                        <x-password-toggle target="password_confirmation" />
                    </div>
                </div>
            </div>

            @if ($isEdit)
                <p class="member-form__note">Biarkan <strong>kata sandi baru</strong> dan konfirmasinya kosong bila anggota tidak perlu mengganti kata sandi. Anggota tidak bisa mengubah email dan kata sandinya sendiri lewat panel; perubahan dari sini langsung berlaku saat berikutnya masuk.</p>
            @endif
        </section>

        <div class="form-actions form-actions--admin">
            <button type="submit" class="btn btn--primary btn--lg">
                {{ $isEdit ? 'Simpan perubahan' : 'Simpan anggota' }}
            </button>
            <a class="btn btn--outline btn--lg" href="{{ route('admin.members.index') }}">Batal</a>
        </div>
    </form>
@endsection
