@extends('layouts.admin')

@section('title', $event->exists ? 'Edit Event' : 'Tambah Event')
@section('heading', $event->exists ? 'Edit event' : 'Tambah event')

@php
    $isEdit = $event->exists;
    $wasSubmitted = session()->hasOldInput();
    $highlightsText = old('highlights_text', implode("\n", $event->highlights ?? []));
    $rundownText = old('rundown_text', collect($event->rundown ?? [])->map(fn ($row) => ($row['time'] ?? '').' | '.($row['activity'] ?? ''))->implode("\n"));
    $categoriesText = old('categories_text', implode(', ', $event->categories ?? []));
    $startsAt = old('starts_at', $event->starts_at?->format('Y-m-d\TH:i'));
    $endsAt = old('ends_at', $event->ends_at?->format('Y-m-d\TH:i'));
@endphp

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>{{ $isEdit ? 'Edit event' : 'Tambah event baru' }}</h1>
            <p>{{ $isEdit ? 'Perbarui informasi event, jadwal, kuota, dan poster.' : 'Isi detail event. Simpan sebagai draf dulu bila masih ingin dirapikan.' }}</p>
        </div>
        <div class="admin-page-head__actions">
            <a class="btn btn--outline" href="{{ route('admin.event.index') }}">Kembali ke daftar</a>
            @if ($isEdit && $event->status === 'published')
                <a class="btn btn--ghost" href="{{ route('events.show', $event->slug) }}" target="_blank" rel="noopener">Lihat di situs</a>
            @endif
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

    <form method="POST" action="{{ $isEdit ? route('admin.event.update', $event) : route('admin.event.store') }}" enctype="multipart/form-data" class="admin-form">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <x-admin-form-actions :cancel-url="route('admin.event.index')" sticky>
            {{ $isEdit ? 'Simpan perubahan' : 'Simpan event' }}
        </x-admin-form-actions>

        <section class="panel tile">
            <div class="panel__head">
                <h2>Informasi utama</h2>
            </div>

            <div class="form-grid">
                <div class="field field--wide">
                    <label for="title">Nama event</label>
                    <input id="title" name="title" type="text" value="{{ old('title', $event->title) }}" required maxlength="120" placeholder="Contoh: Gelombang Run 10K" @error('title') aria-invalid="true" aria-describedby="title_error" @enderror>
                    @error('title')<p class="field-error" id="title_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="category">Kategori utama</label>
                    <input id="category" name="category" type="text" value="{{ old('category', $event->category) }}" list="category-options" required maxlength="40" @error('category') aria-invalid="true" aria-describedby="category_error" @enderror>
                    <datalist id="category-options">
                        <option value="Road Run"></option>
                        <option value="Trail"></option>
                        <option value="Long Run"></option>
                        <option value="Night Run"></option>
                        <option value="Training"></option>
                        <option value="Relay"></option>
                        <option value="Fun Run"></option>
                    </datalist>
                    @error('category')<p class="field-error" id="category_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="distance_label">Label jarak</label>
                    <input id="distance_label" name="distance_label" type="text" value="{{ old('distance_label', $event->distance_label) }}" required maxlength="40" placeholder="Contoh: 10 km atau 8 km (4x2K)" @error('distance_label') aria-invalid="true" aria-describedby="distance_label_error" @enderror>
                    @error('distance_label')<p class="field-error" id="distance_label_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <label for="excerpt">Ringkasan singkat</label>
                    <input id="excerpt" name="excerpt" type="text" value="{{ old('excerpt', $event->excerpt) }}" required maxlength="200" placeholder="Satu kalimat yang tampil di kartu event" @error('excerpt') aria-invalid="true" aria-describedby="excerpt_error" @enderror>
                    @error('excerpt')<p class="field-error" id="excerpt_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <label for="description">Deskripsi lengkap</label>
                    <textarea id="description" name="description" rows="7" required maxlength="6000" placeholder="Ceritakan rute, suasana, dan hal yang membuat event ini layak diikuti. Pisahkan paragraf dengan baris kosong." @error('description') aria-invalid="true" aria-describedby="description_error" @enderror>{{ old('description', $event->description) }}</textarea>
                    <p class="field-hint">Pisahkan paragraf dengan satu baris kosong.</p>
                    @error('description')<p class="field-error" id="description_error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <h2>Waktu dan lokasi</h2>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="starts_at">Mulai</label>
                    <input id="starts_at" name="starts_at" type="datetime-local" value="{{ $startsAt }}" required @error('starts_at') aria-invalid="true" aria-describedby="starts_at_error" @enderror>
                    @error('starts_at')<p class="field-error" id="starts_at_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="ends_at">Selesai <span class="optional">(opsional)</span></label>
                    <input id="ends_at" name="ends_at" type="datetime-local" value="{{ $endsAt }}" @error('ends_at') aria-invalid="true" aria-describedby="ends_at_error" @enderror>
                    @error('ends_at')<p class="field-error" id="ends_at_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <label for="location">Titik kumpul</label>
                    <input id="location" name="location" type="text" value="{{ old('location', $event->location) }}" required maxlength="160" placeholder="Contoh: Gedung Sate, Jl. Diponegoro" @error('location') aria-invalid="true" aria-describedby="location_error" @enderror>
                    @error('location')<p class="field-error" id="location_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="city">Kota / kabupaten</label>
                    <input id="city" name="city" type="text" value="{{ old('city', $event->city) }}" required maxlength="60" @error('city') aria-invalid="true" aria-describedby="city_error" @enderror>
                    @error('city')<p class="field-error" id="city_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="maps_url">Tautan peta <span class="optional">(opsional)</span></label>
                    <input id="maps_url" name="maps_url" type="url" value="{{ old('maps_url', $event->maps_url) }}" maxlength="255" placeholder="https://maps.google.com/?q=..." @error('maps_url') aria-invalid="true" aria-describedby="maps_url_error" @enderror>
                    @error('maps_url')<p class="field-error" id="maps_url_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="pickup_location">Lokasi pengambilan race pack <span class="optional">(opsional)</span></label>
                    <input id="pickup_location" name="pickup_location" type="text" value="{{ old('pickup_location', $event->pickup_location) }}" maxlength="160" placeholder="Kosongkan untuk memakai titik kumpul" @error('pickup_location') aria-invalid="true" aria-describedby="pickup_location_error" @enderror>
                    <p class="field-hint">Ditampilkan di tiket, email peserta, dan halaman pembayaran setelah pembayaran terkonfirmasi.</p>
                    @error('pickup_location')<p class="field-error" id="pickup_location_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <label for="pickup_info">Informasi pengambilan race pack <span class="optional">(opsional)</span></label>
                    <textarea id="pickup_info" name="pickup_info" rows="3" maxlength="2000" placeholder="Contoh: Pengambilan race pack di sekretariat H-2 sampai H-1 pukul 10.00â€“18.00 WIB. Bawa kode tiket atau QR." @error('pickup_info') aria-invalid="true" aria-describedby="pickup_info_error" @enderror>{{ old('pickup_info', $event->pickup_info) }}</textarea>
                    <p class="field-hint">Dikirim ke email peserta bersama nomor peserta dan QR tiket.</p>
                    @error('pickup_info')<p class="field-error" id="pickup_info_error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <h2>Pendaftaran dan publikasi</h2>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="price">Biaya (Rupiah)</label>
                    <input id="price" name="price" type="number" value="{{ old('price', $event->price ?? 0) }}" required min="0" max="100000000" step="1000" inputmode="numeric" @error('price') aria-invalid="true" aria-describedby="price_error" @enderror>
                    <p class="field-hint">Isi 0 untuk event gratis.</p>
                    @error('price')<p class="field-error" id="price_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="quota">Kuota peserta</label>
                    <input id="quota" name="quota" type="number" value="{{ old('quota', $event->quota ?? 50) }}" required min="1" max="100000" inputmode="numeric" @error('quota') aria-invalid="true" aria-describedby="quota_error" @enderror>
                    @error('quota')<p class="field-error" id="quota_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="status">Status publikasi</label>
                    <select id="status" name="status" required @error('status') aria-invalid="true" aria-describedby="status_error" @enderror>
                        <option value="draft" @selected(old('status', $event->status ?? 'draft') === 'draft')>Draf, tidak tampil di situs</option>
                        <option value="published" @selected(old('status', $event->status ?? 'draft') === 'published')>Terbit, tampil di situs</option>
                    </select>
                    @error('status')<p class="field-error" id="status_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="categories_text">Pilihan kategori lari</label>
                    <input id="categories_text" name="categories_text" type="text" value="{{ $categoriesText }}" maxlength="200" placeholder="Contoh: 5K, 10K" @error('categories_text') aria-invalid="true" aria-describedby="categories_text_error" @enderror>
                    <p class="field-hint">Pisahkan dengan koma. Kosongkan untuk memakai label jarak.</p>
                    @error('categories_text')<p class="field-error" id="categories_text_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <div class="check-row">
                        <label class="check">
                            <input type="checkbox" name="registration_open" value="1" @checked($wasSubmitted ? (bool) old('registration_open') : ($event->registration_open ?? true))>
                            <span>Buka pendaftaran untuk event ini</span>
                        </label>
                        <label class="check">
                            <input type="checkbox" name="featured" value="1" @checked($wasSubmitted ? (bool) old('featured') : ($event->featured ?? false))>
                            <span>Tandai sebagai event unggulan</span>
                        </label>
                    </div>
                    <p class="field-hint">Pendaftaran tetap otomatis tertutup bila event sudah lewat atau kuota penuh.</p>
                </div>
            </div>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <h2>Konten rute</h2>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="highlights_text">Yang Anda dapat</label>
                    <textarea id="highlights_text" name="highlights_text" rows="5" maxlength="1200" placeholder="Satu poin per baris&#10;Jersey teknis&#10;Medali finisher&#10;Sarapan bareng" @error('highlights_text') aria-invalid="true" aria-describedby="highlights_text_error" @enderror>{{ $highlightsText }}</textarea>
                    <p class="field-hint">Satu poin per baris.</p>
                    @error('highlights_text')<p class="field-error" id="highlights_text_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="rundown_text">Rundown acara</label>
                    <textarea id="rundown_text" name="rundown_text" rows="5" maxlength="2000" placeholder="05.00 | Kumpul dan pemanasan&#10;05.30 | Start 10K&#10;07.30 | Sarapan bareng" @error('rundown_text') aria-invalid="true" aria-describedby="rundown_text_error" @enderror>{{ $rundownText }}</textarea>
                    <p class="field-hint">Satu baris berisi jam dan kegiatan, dipisah tanda pipa ( | ).</p>
                    @error('rundown_text')<p class="field-error" id="rundown_text_error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <h2>Poster event</h2>
            </div>

            <div class="upload-field" data-image-scope>
                <div class="upload-field__preview">
                    @if ($event->poster_url)
                        <img src="{{ $event->poster_url }}" alt="Poster saat ini untuk {{ $event->title }}" data-image-preview>
                    @else
                        <img src="" alt="Pratinjau poster" data-image-preview hidden>
                    @endif
                </div>
                <div class="upload-field__body">
                    <div class="field">
                        <label for="poster">{{ $isEdit ? 'Ganti poster' : 'Unggah poster' }} <span class="optional">(opsional)</span></label>
                        <input id="poster" name="poster" type="file" accept="image/jpeg,image/png,image/webp" data-image-input data-crop @error('poster') aria-invalid="true" aria-describedby="poster_error" @enderror>
                        <p class="field-hint">Format JPG, PNG, atau WebP, maksimal 5 MB. Anda dapat memotong gambar setelah memilih berkas. Rasio lanskap 4:3 paling pas. Berkas baru baru diunggah setelah tombol Simpan diklik; poster lama dibersihkan otomatis setelah 7 hari.</p>
                        @error('poster')<p class="field-error" id="poster_error">{{ $message }}</p>@enderror
                    </div>

                    @if ($isEdit && $event->poster_url)
                        <label class="check">
                            <input type="checkbox" name="remove_poster" value="1" @checked($wasSubmitted && old('remove_poster'))>
                            <span>Hapus poster saat ini</span>
                        </label>
                    @endif
                </div>
            </div>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <h2>Rute GPX</h2>
                <span class="panel__meta">{{ $isEdit && $event->hasGpx() ? 'Sudah ada berkas' : 'Opsional' }}</span>
            </div>

            <div class="upload-field">
                <div class="upload-field__preview upload-field__preview--gpx">
                    @if ($isEdit && $event->hasGpx())
                        <span class="gpx-current">
                            <x-icon name="flag" width="22" height="22" />
                            <strong>{{ $event->gpx_name ?: 'rute.gpx' }}</strong>
                            <small>{{ $event->gpxSizeLabel() }}</small>
                        </span>
                    @else
                        <span class="gpx-current gpx-current--empty">
                            <x-icon name="flag" width="22" height="22" />
                            <strong>Belum ada GPX</strong>
                            <small>Unggah rute .gpx</small>
                        </span>
                    @endif
                </div>
                <div class="upload-field__body">
                    <div class="field">
                        <label for="gpx">{{ $isEdit && $event->hasGpx() ? 'Ganti berkas GPX' : 'Unggah berkas GPX' }} <span class="optional">(opsional)</span></label>
                        <input id="gpx" name="gpx" type="file" accept=".gpx,application/gpx+xml" @error('gpx') aria-invalid="true" aria-describedby="gpx_error" @enderror>
                        <p class="field-hint">Satu berkas .gpx berisi rute event, maksimal 5 MB. Garis rute dan statistik jaraknya tampil di halaman publik event; berkasnya hanya bisa diunduh peserta aktif lewat halaman tiket dan panel anggota. Berkas baru baru diunggah setelah tombol Simpan diklik; berkas GPX lama dibersihkan otomatis setelah 7 hari.</p>
                        @error('gpx')<p class="field-error" id="gpx_error">{{ $message }}</p>@enderror
                    </div>

                    @if ($isEdit && $event->hasGpx())
                        <label class="check">
                            <input type="checkbox" name="remove_gpx" value="1" @checked($wasSubmitted && old('remove_gpx'))>
                            <span>Hapus rute GPX saat ini</span>
                        </label>
                    @endif
                </div>
            </div>
        </section>

        <div class="form-actions form-actions--admin">
            <button type="submit" class="btn btn--primary btn--lg">
                {{ $isEdit ? 'Simpan perubahan' : 'Simpan event' }}
            </button>
            <a class="btn btn--outline btn--lg" href="{{ route('admin.event.index') }}">Batal</a>
        </div>
    </form>
@endsection
