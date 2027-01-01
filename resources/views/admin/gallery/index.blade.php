@extends('layouts.admin')

@section('title', 'Galeri')
@section('heading', 'Galeri')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Galeri foto</h1>
            <p>Unggah dokumentasi kegiatan, atur album, tautkan ke event, dan tulis kredit fotografer.</p>
        </div>
    </div>

    <div class="admin-grid-gallery">
        <section class="panel tile">
            <div class="panel__head">
                <h2>Unggah foto baru</h2>
            </div>

            @if ($errors->any())
                <div class="form-alert" role="alert">
                    <x-icon name="alert" />
                    <div>
                        <p><strong>Foto belum bisa diunggah.</strong></p>
                        <p>{{ $errors->first() }}</p>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.gallery.store') }}" enctype="multipart/form-data" class="form">
                @csrf

                <x-admin-form-actions icon="plus" sticky>
                    Unggah foto
                </x-admin-form-actions>

                <div class="field">
                    <label for="title">Judul foto</label>
                    <input id="title" name="title" type="text" value="{{ old('title') }}" required maxlength="120" placeholder="Contoh: Briefing rute sebelum start" @error('title') aria-invalid="true" aria-describedby="title_error" @enderror>
                    @error('title')<p class="field-error" id="title_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="album">Album</label>
                    <input id="album" name="album" type="text" value="{{ old('album', $album ?: 'Latihan Rutin') }}" list="album-options" required maxlength="80" @error('album') aria-invalid="true" aria-describedby="album_error" @enderror>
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
                            <option value="{{ $event->id }}" @selected((string) old('event_id') === (string) $event->id)>{{ $event->title }} ({{ $event->starts_at->locale('id')->translatedFormat('j M Y') }})</option>
                        @endforeach
                    </select>
                    @error('event_id')<p class="field-error" id="event_id_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="image">Berkas foto</label>
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" required data-image-input data-crop @error('image') aria-invalid="true" aria-describedby="image_error" @enderror>
                    <p class="field-hint">JPG, PNG, atau WebP, maksimal 5 MB. Setelah memilih foto, Anda dapat memotongnya sebelum diunggah. Foto baru baru diunggah setelah tombol Unggah foto diklik.</p>
                    @error('image')<p class="field-error" id="image_error">{{ $message }}</p>@enderror
                    <div class="upload-inline-preview">
                        <img src="" alt="Pratinjau foto yang dipilih" data-image-preview hidden>
                    </div>
                </div>

                <div class="field">
                    <label for="caption">Keterangan singkat <span class="optional">(opsional)</span></label>
                    <textarea id="caption" name="caption" rows="2" maxlength="200" placeholder="Satu kalimat tentang momen dalam foto" @error('caption') aria-invalid="true" aria-describedby="caption_error" @enderror>{{ old('caption') }}</textarea>
                    @error('caption')<p class="field-error" id="caption_error">{{ $message }}</p>@enderror
                </div>

                <div class="form-row">
                    <div class="field">
                        <label for="photographer">Fotografer <span class="optional">(opsional)</span></label>
                        <input id="photographer" name="photographer" type="text" value="{{ old('photographer') }}" maxlength="100" placeholder="Nama atau tim dokumentasi" @error('photographer') aria-invalid="true" aria-describedby="photographer_error" @enderror>
                        @error('photographer')<p class="field-error" id="photographer_error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field">
                        <label for="license">Lisensi <span class="optional">(opsional)</span></label>
                        <input id="license" name="license" type="text" value="{{ old('license') }}" maxlength="50" placeholder="Contoh: CC BY-SA 4.0" @error('license') aria-invalid="true" aria-describedby="license_error" @enderror>
                        @error('license')<p class="field-error" id="license_error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="field">
                    <label for="credit_url">Tautan sumber foto <span class="optional">(opsional)</span></label>
                    <input id="credit_url" name="credit_url" type="url" value="{{ old('credit_url') }}" maxlength="255" placeholder="https://..." @error('credit_url') aria-invalid="true" aria-describedby="credit_url_error" @enderror>
                    @error('credit_url')<p class="field-error" id="credit_url_error">{{ $message }}</p>@enderror
                </div>

                <div class="form-row">
                    <div class="field">
                        <label for="sort_order">Urutan tampil</label>
                        <input id="sort_order" name="sort_order" type="number" value="{{ old('sort_order', $nextSortOrder) }}" min="0" max="9999" inputmode="numeric" @error('sort_order') aria-invalid="true" aria-describedby="sort_order_error" @enderror>
                        <p class="field-hint">Angka kecil tampil lebih dulu.</p>
                        @error('sort_order')<p class="field-error" id="sort_order_error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <label class="check">
                    <input type="checkbox" name="featured" value="1" @checked(old('featured'))>
                    <span>Tampilkan sebagai foto unggulan di beranda</span>
                </label>

                <button type="submit" class="btn btn--primary btn--block">
                    <x-icon name="plus" width="18" height="18" />
                    Unggah foto
                </button>
            </form>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <h2>Foto tersimpan</h2>
                <span class="panel__meta">{{ $photos->total() }} foto</span>
            </div>

            <form class="filter-form filter-form--inline" method="GET" action="{{ route('admin.gallery.index') }}" aria-label="Filter galeri">
                <div class="field">
                    <label for="filter-album">Album</label>
                    <select id="filter-album" name="album">
                        <option value="">Semua album</option>
                        @foreach ($albums as $albumName)
                            <option value="{{ $albumName }}" @selected($album === $albumName)>{{ $albumName }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="filter-q">Cari foto</label>
                    <input id="filter-q" type="search" name="q" value="{{ $search }}" placeholder="Judul, keterangan, fotografer">
                </div>
                <div class="filter-form__actions">
                    <button type="submit" class="btn btn--outline">Filter</button>
                    @if ($album !== '' || $search !== '')
                        <a class="btn btn--ghost" href="{{ route('admin.gallery.index') }}">Reset</a>
                    @endif
                </div>
            </form>

            @if ($photos->isEmpty())
                <div class="empty-state empty-state--compact">
                    <h3>Tidak ada foto yang cocok</h3>
                    <p>Ubah filter di atas atau unggah foto baru lewat formulir di samping.</p>
                </div>
            @else
                <div class="admin-photo-grid">
                    @foreach ($photos as $photo)
                        <article class="admin-photo">
                            <div class="admin-photo__media">
                                <img src="{{ $photo->image_url }}" alt="{{ $photo->title }}" width="{{ $photo->width ?? 800 }}" height="{{ $photo->height ?? 600 }}" loading="lazy" decoding="async">
                            </div>
                            <div class="admin-photo__body">
                                <h3>{{ $photo->title }}</h3>
                                <p class="admin-photo__meta">{{ $photo->album }}@if ($photo->event), {{ $photo->event->title }}@endif</p>
                                <p class="admin-photo__sub">Urutan {{ $photo->sort_order }}@if ($photo->featured), unggulan @endif @if ($photo->photographer), foto {{ $photo->photographer }} @endif</p>
                                <div class="admin-photo__actions">
                                    <a class="btn btn--outline btn--xs" href="{{ route('admin.gallery.edit', $photo) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.gallery.destroy', $photo) }}" data-confirm="Hapus foto &quot;{{ $photo->title }}&quot; dari galeri? Tindakan ini tidak bisa dibatalkan.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn--danger btn--xs">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @include('partials.pagination', ['paginator' => $photos])
            @endif
        </section>
    </div>
@endsection
