@extends('layouts.admin')

@section('title', 'Teks Halaman')
@section('heading', 'Teks halaman')

@php
    $copy = $content['copy'] ?? \App\Support\SiteSettings::copyDefaults();
@endphp

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Teks halaman</h1>
            <p>Pilih halaman lewat menu di bawah, lalu ubah kata-kata yang tampil di halaman itu saja. Setiap halaman punya isiannya sendiri supaya lebih mudah dicari. Perubahan langsung tampil setelah disimpan.</p>
        </div>
        <div class="admin-page-head__actions">
            <a class="btn btn--outline" href="{{ route('home') }}" target="_blank" rel="noopener">Lihat situs publik</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="form-alert" role="alert">
            <x-icon name="alert" />
            <div>
                <p><strong>Ada {{ $errors->count() }} isian yang perlu diperbaiki.</strong></p>
                <p>Pesan kesalahan tampil di bawah masing-masing isian. Periksa kembali panjang teksnya.</p>
            </div>
        </div>
    @endif

    <nav class="panel tile" aria-label="Pilih halaman yang akan diedit">
        <div class="panel__head">
            <div>
                <h2>Pilih halaman</h2>
                <p class="panel__note">Hanya isian milik halaman yang dipilih yang ditampilkan. Nama brand, logo, hero, visi &amp; misi, cerita, jadwal, FAQ, kontak, dan warna situs diatur di menu Konten situs.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.copy.edit') }}" class="filter-form filter-form--inline" aria-label="Pilih halaman teks">
            <div class="field">
                <label for="copy-page">Halaman</label>
                <select id="copy-page" name="halaman">
                    @foreach ($groups as $groupKey => $label)
                        <option value="{{ $groupKey }}" @selected($activeGroup === $groupKey)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-form__actions">
                <button type="submit" class="btn btn--outline">Tampilkan halaman</button>
            </div>
        </form>
    </nav>

    <form method="POST" action="{{ route('admin.copy.update') }}" class="admin-form">
        @csrf
        @method('PUT')
        <input type="hidden" name="halaman" value="{{ $activeGroup }}">

        <x-admin-form-actions :cancel-url="route('admin.dashboard')" sticky>
            Simpan teks halaman
        </x-admin-form-actions>

        <section class="panel tile" id="teks-{{ $activeGroup }}">
            <div class="panel__head">
                <div>
                    <h2>{{ $active['label'] }}</h2>
                    <p class="panel__note">{{ $active['description'] }}</p>
                </div>
            </div>

            <div class="form-grid">
                @foreach ($active['fields'] as $fieldKey => $field)
                    @php
                        $inputId = 'copy_'.$activeGroup.'_'.$fieldKey;
                        $name = 'copy['.$activeGroup.']['.$fieldKey.']';
                        $value = old('copy.'.$activeGroup.'.'.$fieldKey, $copy[$activeGroup][$fieldKey] ?? $field['default']);
                        $hasError = $errors->has('copy.'.$activeGroup.'.'.$fieldKey);
                    @endphp
                    <div class="field {{ $field['type'] === 'textarea' ? 'field--wide' : '' }}">
                        <label for="{{ $inputId }}">{{ $field['label'] }}</label>
                        @if ($field['type'] === 'textarea')
                            <textarea id="{{ $inputId }}" name="{{ $name }}" rows="3" maxlength="{{ $field['max'] }}" @if ($hasError) aria-invalid="true" aria-describedby="{{ $inputId }}_error" @endif>{{ $value }}</textarea>
                        @else
                            <input id="{{ $inputId }}" name="{{ $name }}" type="text" value="{{ $value }}" maxlength="{{ $field['max'] }}" @if ($hasError) aria-invalid="true" aria-describedby="{{ $inputId }}_error" @endif>
                        @endif
                        @if (! empty($field['hint']))
                            <p class="field-hint">{{ $field['hint'] }}</p>
                        @endif
                        @error('copy.'.$activeGroup.'.'.$fieldKey)
                            <p class="field-error" id="{{ $inputId }}_error">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>
        </section>

        <div class="form-actions form-actions--admin">
            <button type="submit" class="btn btn--primary btn--lg">Simpan teks halaman</button>
            <a class="btn btn--outline btn--lg" href="{{ route('admin.dashboard') }}">Batal</a>
        </div>
    </form>
@endsection
