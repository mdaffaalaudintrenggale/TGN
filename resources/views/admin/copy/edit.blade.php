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
            <p>Atur seluruh kata-kata di halaman publik, mulai dari navigasi dan beranda sampai halaman event, galeri, pendaftaran, panel anggota, halaman masuk, dan halaman 404. Perubahan langsung tampil setelah disimpan.</p>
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

    <form method="POST" action="{{ route('admin.copy.update') }}" class="admin-form">
        @csrf
        @method('PUT')

        <nav class="panel tile" aria-label="Bagian teks halaman">
            <div class="panel__head">
                <div>
                    <h2>Bagian halaman</h2>
                    <p class="panel__note">Pilih bagian untuk langsung melompat ke isiannya. Nama brand, logo, hero, visi &amp; misi, cerita, jadwal, FAQ, kontak, dan warna situs diatur di menu Konten situs.</p>
                </div>
            </div>
            <div class="summary-chips">
                @foreach ($schema as $groupKey => $group)
                    <a class="summary-chip" href="#teks-{{ $groupKey }}">{{ $group['label'] }}</a>
                @endforeach
            </div>
        </nav>

        @foreach ($schema as $groupKey => $group)
            <section class="panel tile" id="teks-{{ $groupKey }}">
                <div class="panel__head">
                    <div>
                        <h2>{{ $group['label'] }}</h2>
                        <p class="panel__note">{{ $group['description'] }}</p>
                    </div>
                </div>

                <div class="form-grid">
                    @foreach ($group['fields'] as $fieldKey => $field)
                        @php
                            $inputId = 'copy_'.$groupKey.'_'.$fieldKey;
                            $name = 'copy['.$groupKey.']['.$fieldKey.']';
                            $value = old('copy.'.$groupKey.'.'.$fieldKey, $copy[$groupKey][$fieldKey] ?? $field['default']);
                            $hasError = $errors->has('copy.'.$groupKey.'.'.$fieldKey);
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
                            @error('copy.'.$groupKey.'.'.$fieldKey)
                                <p class="field-error" id="{{ $inputId }}_error">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        <div class="form-actions form-actions--admin">
            <button type="submit" class="btn btn--primary btn--lg">Simpan teks halaman</button>
            <a class="btn btn--outline btn--lg" href="{{ route('admin.dashboard') }}">Batal</a>
        </div>
    </form>
@endsection
