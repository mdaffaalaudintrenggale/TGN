@extends('layouts.admin')

@section('title', 'Edit Foto')
@section('heading', 'Edit foto')

@php
    $wasSubmitted = session()->hasOldInput();
@endphp

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Edit foto galeri</h1>
            <p>Perbarui judul, album, kredit, urutan tampil, atau ganti berkas fotonya.</p>
        </div>
        <div class="admin-page-head__actions">
            <a class="btn btn--outline" href="{{ route('admin.gallery.index') }}">Kembali ke galeri</a>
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

    <div class="admin-grid-gallery">
        <section class="panel tile">
            <div class="panel__head">
                <h2>Pratinjau foto</h2>
            </div>
            <figure class="admin-preview">
                <img src="{{ $photo->image_url }}" alt="{{ $photo->title }}" id="photo-current-preview" data-image-preview>
                <figcaption>
                    {{ $photo->title }}
                    <span>{{ $photo->width && $photo->height ? $photo->width.' x '.$photo->height.' piksel' : 'Ukuran tidak tercatat' }}</span>
                </figcaption>
            </figure>
            <a class="btn btn--outline btn--block" href="{{ route('gallery.index', ['album' => $photo->album]) }}" target="_blank" rel="noopener">Lihat album di situs publik</a>

            <div class="danger-zone">
                <h2>Hapus foto</h2>
                <p>Foto akan hilang dari galeri publik. Berkas unggahannya dibersihkan otomatis setelah 7 hari bila bukan aset bawaan.</p>
                <form method="POST" action="{{ route('admin.gallery.destroy', $photo) }}" data-confirm="Hapus foto &quot;{{ $photo->title }}&quot; dari galeri? Tindakan ini tidak bisa dibatalkan.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn--danger">Hapus foto ini</button>
                </form>
            </div>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <h2>Detail foto</h2>
            </div>

            <form method="POST" action="{{ route('admin.gallery.update', $photo) }}" enctype="multipart/form-data" class="form">
                @csrf
                @method('PATCH')

                <x-admin-form-actions :cancel-url="route('admin.gallery.index')" sticky>
                    Simpan perubahan
                </x-admin-form-actions>

                <div class="field">
                    <label for="title">Judul foto</label>
                    <input id="title" name="title" type="text" value="{{ old('title', $photo->title) }}" required maxlength="120" @error('title') aria-invalid="true" aria-describedby="title_error" @enderror>
                    @error('title')<p class="field-error" id="title_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="album">Album</label>
                    <input id="album" name="album" type="text" value="{{ old('album', $photo->album) }}" list="album-options" required maxlength="80" @error('album') aria-invalid="true" aria-describedby="album_error" @enderror>
                    <datalist id="album-options">
                        @foreach ($albums as $albumName)
                            <option value="{{ $albumName }}"></option>
                        @endforeach
                    </datalist>
                    @error('album')<p class="field-error" id="album_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="event_id">Tautkan ke event <span class="optional">(opsional)</span></label>
                    <select id="event_id" name="event_id" @error('event_id') aria-invalid="true" aria-describedby="event_id_error" @enderror>
                        <option value="">Tidak ditautkan</option>
                        @foreach ($events as $event)
                            <option value="{{ $event->id }}" @selected((string) old('event_id', $photo->event_id) === (string) $event->id)>{{ $event->title }} ({{ $event->starts_at->locale('id')->translatedFormat('j M Y') }})</option>
                        @endforeach
                    </select>
                    @error('event_id')<p class="field-error" id="event_id_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="image">Ganti berkas foto <span class="optional">(opsional)</span></label>
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" data-image-input data-crop data-preview-selector="#photo-current-preview" @error('image') aria-invalid="true" aria-describedby="image_error" @enderror>
                    <p class="field-hint">Biarkan kosong bila tidak ingin mengganti foto. Maksimal 5 MB. Setelah memilih foto, Anda dapat memotongnya sebelum disimpan. Berkas baru baru diunggah setelah tombol Simpan perubahan diklik; berkas lama dibersihkan otomatis setelah 7 hari.</p>
                    @error('image')<p class="field-error" id="image_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="caption">Keterangan singkat <span class="optional">(opsional)</span></label>
                    <textarea id="caption" name="caption" rows="2" maxlength="200" @error('caption') aria-invalid="true" aria-describedby="caption_error" @enderror>{{ old('caption', $photo->caption) }}</textarea>
                    @error('caption')<p class="field-error" id="caption_error">{{ $message }}</p>@enderror
                </div>

                <div class="form-row">
                    <div class="field">
                        <label for="photographer">Fotografer <span class="optional">(opsional)</span></label>
                        <input id="photographer" name="photographer" type="text" value="{{ old('photographer', $photo->photographer) }}" maxlength="100" @error('photographer') aria-invalid="true" aria-describedby="photographer_error" @enderror>
                        @error('photographer')<p class="field-error" id="photographer_error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field">
                        <label for="license">Lisensi <span class="optional">(opsional)</span></label>
                        <input id="license" name="license" type="text" value="{{ old('license', $photo->license) }}" maxlength="50" @error('license') aria-invalid="true" aria-describedby="license_error" @enderror>
                        @error('license')<p class="field-error" id="license_error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="field">
                    <label for="credit_url">Tautan sumber foto <span class="optional">(opsional)</span></label>
                    <input id="credit_url" name="credit_url" type="url" value="{{ old('credit_url', $photo->credit_url) }}" maxlength="255" @error('credit_url') aria-invalid="true" aria-describedby="credit_url_error" @enderror>
                    @error('credit_url')<p class="field-error" id="credit_url_error">{{ $message }}</p>@enderror
                </div>

                <div class="form-row">
                    <div class="field">
                        <label for="sort_order">Urutan tampil</label>
                        <input id="sort_order" name="sort_order" type="number" value="{{ old('sort_order', $photo->sort_order) }}" min="0" max="9999" inputmode="numeric" @error('sort_order') aria-invalid="true" aria-describedby="sort_order_error" @enderror>
                        @error('sort_order')<p class="field-error" id="sort_order_error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <label class="check">
                    <input type="checkbox" name="featured" value="1" @checked($wasSubmitted ? (bool) old('featured') : $photo->featured)>
                    <span>Tampilkan sebagai foto unggulan di beranda</span>
                </label>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary btn--lg">Simpan perubahan</button>
                    <a class="btn btn--outline btn--lg" href="{{ route('admin.gallery.index') }}">Batal</a>
                </div>
            </form>
        </section>
    </div>
@endsection
