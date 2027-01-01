@extends('layouts.admin')

@section('title', 'Konten Situs')
@section('heading', 'Konten situs')

@php
    $hasOld = session()->hasOldInput();

    $missionRows = $hasOld
        ? collect(old('mission_title', []))->map(fn ($title, $index) => [
            'title' => (string) $title,
            'body' => (string) old("mission_body.$index", ''),
        ])->values()->all()
        : ($content['mission'] ?? []);

    $valueRows = $hasOld
        ? collect(old('values_title', []))->map(fn ($title, $index) => [
            'title' => (string) $title,
            'body' => (string) old("values_body.$index", ''),
        ])->values()->all()
        : ($content['about']['values'] ?? []);

    $scheduleRows = $hasOld
        ? collect(old('schedule_day', []))->map(fn ($day, $index) => [
            'day' => (string) $day,
            'time' => (string) old("schedule_time.$index", ''),
            'place' => (string) old("schedule_place.$index", ''),
            'type' => (string) old("schedule_type.$index", ''),
        ])->values()->all()
        : ($content['schedule'] ?? []);

    $faqRows = $hasOld
        ? collect(old('faq_question', []))->map(fn ($question, $index) => [
            'question' => (string) $question,
            'answer' => (string) old("faq_answer.$index", ''),
        ])->values()->all()
        : ($content['faq'] ?? []);

    $brand = $content['brand'];
    $logoSavedUrl = $brand['logo_url'] ?? null;
    $logoSize = \App\Support\SiteSettings::normalizeLogoSize(old('brand.logo_size', $brand['logo_size'] ?? \App\Support\SiteSettings::LOGO_SIZE_DEFAULT));
    $logoScale = number_format($logoSize / 100, 2, '.', '');
    $removeSavedLogo = $hasOld && (bool) old('brand.remove_logo');
    $previewLogoSrc = $removeSavedLogo ? null : $logoSavedUrl;
    $previewSiteName = (string) old('brand.site_name', $brand['site_name']);
    $previewTagline = (string) old('brand.tagline', $brand['tagline']);
@endphp

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Konten situs</h1>
            <p>Ubah nama brand, logo, teks hero, rute GPX beranda, visi dan misi, cerita komunitas, jadwal mingguan, FAQ, dan kontak. Perubahan langsung tampil di situs publik.</p>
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
                <p>Pesan kesalahan tampil di bawah masing-masing isian. Periksa juga bagian gambar dan daftar.</p>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.content.update') }}" enctype="multipart/form-data" class="admin-form">
        @csrf
        @method('PUT')

        <x-admin-form-actions :cancel-url="route('admin.dashboard')" sticky>
            Simpan konten situs
        </x-admin-form-actions>

        <section class="panel tile">
            <div class="panel__head">
                <h2>Identitas dan logo</h2>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="brand_site_name">Nama situs</label>
                    <input id="brand_site_name" name="brand[site_name]" type="text" value="{{ old('brand.site_name', $content['brand']['site_name']) }}" required maxlength="80" @error('brand.site_name') aria-invalid="true" aria-describedby="brand_site_name_error" @enderror>
                    @error('brand.site_name')<p class="field-error" id="brand_site_name_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="brand_tagline">Tagline</label>
                    <input id="brand_tagline" name="brand[tagline]" type="text" value="{{ old('brand.tagline', $content['brand']['tagline']) }}" maxlength="160" @error('brand.tagline') aria-invalid="true" aria-describedby="brand_tagline_error" @enderror>
                    @error('brand.tagline')<p class="field-error" id="brand_tagline_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <label for="brand_footer_note">Catatan footer</label>
                    <textarea id="brand_footer_note" name="brand[footer_note]" rows="2" maxlength="300" @error('brand.footer_note') aria-invalid="true" aria-describedby="brand_footer_note_error" @enderror>{{ old('brand.footer_note', $content['brand']['footer_note']) }}</textarea>
                    @error('brand.footer_note')<p class="field-error" id="brand_footer_note_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <div class="upload-field" data-image-scope>
                        <div class="upload-field__preview upload-field__preview--logo">
                            <img src="{{ $content['brand']['logo_url'] ?? '' }}" alt="Logo saat ini" data-image-preview @if (empty($content['brand']['logo_url'])) hidden @endif>
                        </div>
                        <div class="upload-field__body">
                            <div class="field">
                                <label for="brand_logo">Logo situs <span class="optional">(opsional)</span></label>
                                <input id="brand_logo" name="brand[logo]" type="file" accept="image/jpeg,image/png,image/webp" data-image-input data-crop data-crop-remove-bg @error('brand.logo') aria-invalid="true" aria-describedby="brand_logo_error" @enderror>
                                <p class="field-hint">Format JPG, PNG, atau WebP, maksimal 2 MB. Setelah memilih logo, Anda dapat memotongnya dan mencentang <strong>Hapus latar belakang logo</strong> di jendela potong agar latar polos menjadi transparan. Untuk logo yang sudah tersimpan, klik tombol <strong>Hapus latar belakang logo</strong> di bawah lalu simpan. Logo tampil utuh mengikuti rasio hasil potongan di header, menu seluler, footer, halaman masuk, dan sidebar panel admin. Bila kosong, situs memakai tanda gelombang bawaan. Berkas baru baru diunggah setelah tombol Simpan diklik; berkas lama dibersihkan otomatis setelah 7 hari.</p>
                                @error('brand.logo')<p class="field-error" id="brand_logo_error">{{ $message }}</p>@enderror

                                <div class="logo-bg-actions">
                                    <button type="button" class="btn btn--outline btn--sm" data-logo-remove-bg @if (empty($content['brand']['logo_url'])) hidden @endif>Hapus latar belakang logo</button>
                                    <p class="field-hint logo-bg-actions__status" data-logo-remove-bg-status role="status" aria-live="polite" hidden></p>
                                </div>
                            </div>

                            @if (! empty($content['brand']['logo_url']))
                                <label class="check">
                                    <input type="checkbox" name="brand[remove_logo]" value="1" @checked($hasOld && old('brand.remove_logo'))>
                                    <span>Hapus logo saat ini dan kembali ke tanda bawaan</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="field field--wide">
                    <div class="logo-size-control">
                        <div class="logo-size-control__head">
                            <label for="brand_logo_size">Ukuran logo</label>
                            <output for="brand_logo_size" data-logo-size-output>{{ $logoSize }}%</output>
                        </div>
                        <input
                            id="brand_logo_size"
                            name="brand[logo_size]"
                            type="range"
                            min="{{ \App\Support\SiteSettings::LOGO_SIZE_MIN }}"
                            max="{{ \App\Support\SiteSettings::LOGO_SIZE_MAX }}"
                            step="5"
                            value="{{ $logoSize }}"
                            data-logo-size-input
                            aria-describedby="brand_logo_size_hint{{ $errors->has('brand.logo_size') ? ' brand_logo_size_error' : '' }}"
                            @error('brand.logo_size') aria-invalid="true" @enderror
                        >
                        <div class="logo-size-control__scale" aria-hidden="true">
                            <span>Lebih kecil</span>
                            <span>Bawaan 100%</span>
                            <span>Lebih besar</span>
                        </div>
                        <p class="field-hint" id="brand_logo_size_hint">Geser untuk memperbesar atau memperkecil logo di seluruh halaman. Perubahan baru diterapkan ke situs setelah tombol Simpan diklik.</p>
                        @error('brand.logo_size')<p class="field-error" id="brand_logo_size_error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="field field--wide">
                    <div class="logo-preview" data-logo-preview data-logo-saved-src="{{ $logoSavedUrl }}" style="--brand-logo-scale: {{ $logoScale }};">
                        <div class="logo-preview__head">
                            <div>
                                <p class="logo-preview__eyebrow">Pratinjau sebelum disimpan</p>
                                <h3>Seperti ini logo tampil di situs</h3>
                                <p class="logo-preview__desc">Pilih berkas logo baru, ubah ukuran, atau ubah nama situs untuk melihat hasilnya di bawah. Situs publik baru berubah setelah tombol Simpan diklik.</p>
                            </div>
                            <span class="logo-preview__badge" data-logo-size-badge>{{ $logoSize }}%</span>
                        </div>

                        <div class="logo-preview__grid">
                            <div class="logo-preview__sample">
                                <span class="logo-preview__label">Header situs</span>
                                <div class="logo-preview__nav">
                                    <x-logo-preview-brand :src="$previewLogoSrc" :name="$previewSiteName !== '' ? $previewSiteName : 'Nama situs'" />
                                    <span class="logo-preview__links" aria-hidden="true"><i></i><i></i><i></i></span>
                                    <span class="logo-preview__pill">Daftar event</span>
                                </div>
                            </div>

                            <div class="logo-preview__sample">
                                <span class="logo-preview__label">Footer situs</span>
                                <div class="logo-preview__footer">
                                    <x-logo-preview-brand :src="$previewLogoSrc" :name="$previewSiteName !== '' ? $previewSiteName : 'Nama situs'" />
                                    <span class="logo-preview__lines" aria-hidden="true"><i></i><i></i></span>
                                </div>
                            </div>

                            <div class="logo-preview__sample">
                                <span class="logo-preview__label">Halaman masuk</span>
                                <div class="logo-preview__auth">
                                    <x-logo-preview-brand :src="$previewLogoSrc" :name="$previewSiteName !== '' ? $previewSiteName : 'Nama situs'" />
                                    <span class="logo-preview__tagline" data-logo-preview-tagline>{{ $previewTagline !== '' ? $previewTagline : 'Tagline situs' }}</span>
                                </div>
                            </div>

                            <div class="logo-preview__sample">
                                <span class="logo-preview__label">Sidebar panel admin</span>
                                <div class="logo-preview__admin">
                                    <x-logo-preview-brand :src="$previewLogoSrc" :name="$previewSiteName !== '' ? $previewSiteName : 'Nama situs'" />
                                    <span class="logo-preview__admin-lines" aria-hidden="true"><i></i><i></i><i></i></span>
                                </div>
                            </div>
                        </div>

                        <p class="logo-preview__foot">Ukuran logo berlaku untuk semua penempatan dan mengikuti rasio asli berkas agar tidak terpotong.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <h2>Bagian hero beranda</h2>
            </div>

            <div class="form-grid">
                <div class="field field--wide">
                    <label for="hero_title">Judul utama</label>
                    <input id="hero_title" name="hero[title]" type="text" value="{{ old('hero.title', $content['hero']['title']) }}" required maxlength="120" @error('hero.title') aria-invalid="true" aria-describedby="hero_title_error" @enderror>
                    <p class="field-hint">Usahakan tujuh kata atau kurang agar tetap besar dan rapi di layar lebar.</p>
                    @error('hero.title')<p class="field-error" id="hero_title_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <label for="hero_sentence">Kalimat pembuka</label>
                    <textarea id="hero_sentence" name="hero[sentence]" rows="2" required maxlength="240" @error('hero.sentence') aria-invalid="true" aria-describedby="hero_sentence_error" @enderror>{{ old('hero.sentence', $content['hero']['sentence']) }}</textarea>
                    @error('hero.sentence')<p class="field-error" id="hero_sentence_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <label for="hero_image_alt">Teks alternatif foto hero</label>
                    <input id="hero_image_alt" name="hero[image_alt]" type="text" value="{{ old('hero.image_alt', $content['hero']['image_alt']) }}" required maxlength="160" @error('hero.image_alt') aria-invalid="true" aria-describedby="hero_image_alt_error" @enderror>
                    <p class="field-hint">Jelaskan isi foto untuk pembaca layar dan mesin pencari.</p>
                    @error('hero.image_alt')<p class="field-error" id="hero_image_alt_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="hero_image_credit">Kredit fotografer</label>
                    <input id="hero_image_credit" name="hero[image_credit]" type="text" value="{{ old('hero.image_credit', $content['hero']['image_credit'] ?? '') }}" maxlength="140" placeholder="Nama fotografer atau lembaga" @error('hero.image_credit') aria-invalid="true" aria-describedby="hero_image_credit_error" @enderror>
                    @error('hero.image_credit')<p class="field-error" id="hero_image_credit_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="hero_image_credit_url">Tautan sumber foto hero</label>
                    <input id="hero_image_credit_url" name="hero[image_credit_url]" type="url" value="{{ old('hero.image_credit_url', $content['hero']['image_credit_url'] ?? '') }}" maxlength="255" placeholder="https://..." @error('hero.image_credit_url') aria-invalid="true" aria-describedby="hero_image_credit_url_error" @enderror>
                    @error('hero.image_credit_url')<p class="field-error" id="hero_image_credit_url_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <div class="upload-field" data-image-scope>
                        <div class="upload-field__preview">
                            <img src="{{ $content['hero']['image_url'] }}" alt="Foto hero saat ini" data-image-preview>
                        </div>
                        <div class="upload-field__body">
                            <div class="field">
                                <label for="hero_image">Ganti foto hero <span class="optional">(opsional)</span></label>
                                <input id="hero_image" name="hero[image]" type="file" accept="image/jpeg,image/png,image/webp" data-image-input data-crop @error('hero.image') aria-invalid="true" aria-describedby="hero_image_error" @enderror>
                                <p class="field-hint">Format JPG, PNG, atau WebP, maksimal 5 MB. Anda dapat memotong gambar setelah memilih berkas. Rasio lanskap 16:9 atau 4:3 paling pas.</p>
                                @error('hero.image')<p class="field-error" id="hero_image_error">{{ $message }}</p>@enderror
                            </div>

                            <label class="check">
                                <input type="checkbox" name="hero[remove_image]" value="1" @checked($hasOld && old('hero.remove_image'))>
                                <span>Kembalikan ke foto hero bawaan</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="field field--wide">
                    <div class="upload-field" data-image-scope>
                        <div class="upload-field__preview">
                            <img src="{{ $content['hero']['background_url'] ?? '' }}" alt="Gambar latar belakang hero saat ini" data-image-preview @if (empty($content['hero']['background_url'])) hidden @endif>
                        </div>
                        <div class="upload-field__body">
                            <div class="field">
                                <label for="hero_background">Gambar latar belakang pembuka <span class="optional">(opsional)</span></label>
                                <input id="hero_background" name="hero[background]" type="file" accept="image/jpeg,image/png,image/webp" data-image-input data-crop @error('hero.background') aria-invalid="true" aria-describedby="hero_background_error" @enderror>
                                <p class="field-hint">Format JPG, PNG, atau WebP, maksimal 5 MB. Anda dapat memotong gambar setelah memilih berkas. Tampil di belakang bagian pembuka beranda di atas pola kontur situs. Bila kosong, latar hanya memakai warna dan pola situs.</p>
                                @error('hero.background')<p class="field-error" id="hero_background_error">{{ $message }}</p>@enderror
                            </div>

                            @if (! empty($content['hero']['background_url']))
                                <label class="check">
                                    <input type="checkbox" name="hero[remove_background]" value="1" @checked($hasOld && old('hero.remove_background'))>
                                    <span>Hapus gambar latar belakang pembuka</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @php
            $homeGpx = $content['home_gpx'] ?? [];
            $hasHomeGpx = filled($homeGpx['gpx_disk'] ?? null) && filled($homeGpx['gpx_path'] ?? null);
        @endphp

        <section class="panel tile" id="rute-gpx">
            <div class="panel__head">
                <div>
                    <h2>Rute GPX beranda</h2>
                    <p class="panel__meta">Bagian ini tampil di beranda setelah cerita komunitas bila ada berkas GPX. Sisi kiri berisi kalimat dan tombol unduh GPX serta Google Maps, sisi kanan menampilkan pratinjau rute dari berkas GPX tersebut.</p>
                </div>
                <span class="panel__meta">{{ $hasHomeGpx ? 'Berkas sudah ada' : 'Opsional' }}</span>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="home_gpx_eyebrow">Label kecil</label>
                    <input id="home_gpx_eyebrow" name="home_gpx[eyebrow]" type="text" value="{{ old('home_gpx.eyebrow', $homeGpx['eyebrow'] ?? '') }}" required maxlength="40" @error('home_gpx.eyebrow') aria-invalid="true" aria-describedby="home_gpx_eyebrow_error" @enderror>
                    @error('home_gpx.eyebrow')<p class="field-error" id="home_gpx_eyebrow_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="home_gpx_title">Judul bagian</label>
                    <input id="home_gpx_title" name="home_gpx[title]" type="text" value="{{ old('home_gpx.title', $homeGpx['title'] ?? '') }}" required maxlength="100" @error('home_gpx.title') aria-invalid="true" aria-describedby="home_gpx_title_error" @enderror>
                    @error('home_gpx.title')<p class="field-error" id="home_gpx_title_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <label for="home_gpx_body">Kalimat ajakan</label>
                    <textarea id="home_gpx_body" name="home_gpx[body]" rows="2" required maxlength="300" @error('home_gpx.body') aria-invalid="true" aria-describedby="home_gpx_body_error" @enderror>{{ old('home_gpx.body', $homeGpx['body'] ?? '') }}</textarea>
                    @error('home_gpx.body')<p class="field-error" id="home_gpx_body_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="home_gpx_download_label">Teks tombol unduh GPX</label>
                    <input id="home_gpx_download_label" name="home_gpx[download_label]" type="text" value="{{ old('home_gpx.download_label', $homeGpx['download_label'] ?? '') }}" required maxlength="60" @error('home_gpx.download_label') aria-invalid="true" aria-describedby="home_gpx_download_label_error" @enderror>
                    @error('home_gpx.download_label')<p class="field-error" id="home_gpx_download_label_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="home_gpx_maps_label">Teks tombol Google Maps</label>
                    <input id="home_gpx_maps_label" name="home_gpx[maps_label]" type="text" value="{{ old('home_gpx.maps_label', $homeGpx['maps_label'] ?? '') }}" required maxlength="60" @error('home_gpx.maps_label') aria-invalid="true" aria-describedby="home_gpx_maps_label_error" @enderror>
                    @error('home_gpx.maps_label')<p class="field-error" id="home_gpx_maps_label_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <label for="home_gpx_maps_url">Tautan Google Maps</label>
                    <input id="home_gpx_maps_url" name="home_gpx[maps_url]" type="url" value="{{ old('home_gpx.maps_url', $homeGpx['maps_url'] ?? '') }}" maxlength="255" placeholder="https://maps.google.com/?q=..." @error('home_gpx.maps_url') aria-invalid="true" aria-describedby="home_gpx_maps_url_error" @enderror>
                    <p class="field-hint">Tombol Google Maps hanya tampil bila tautan ini diisi. Gunakan tautan lokasi atau titik kumpul rute.</p>
                    @error('home_gpx.maps_url')<p class="field-error" id="home_gpx_maps_url_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <div class="upload-field">
                        <div class="upload-field__preview upload-field__preview--gpx">
                            @if ($hasHomeGpx)
                                <span class="gpx-current">
                                    <x-icon name="flag" width="22" height="22" />
                                    <strong>{{ ($homeGpx['gpx_name'] ?? '') ?: 'rute.gpx' }}</strong>
                                    <small>Berkas GPX beranda</small>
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
                                <label for="home_gpx_file">{{ $hasHomeGpx ? 'Ganti berkas GPX' : 'Unggah berkas GPX' }} <span class="optional">(opsional)</span></label>
                                <input id="home_gpx_file" name="home_gpx[gpx]" type="file" accept=".gpx,application/gpx+xml" @error('home_gpx.gpx') aria-invalid="true" aria-describedby="home_gpx_gpx_error" @enderror>
                                <p class="field-hint">Satu berkas .gpx berisi rute untuk beranda, maksimal 5 MB. Pratinjau garis rute diambil dari berkas ini. Tombol unduh terbuka untuk semua pengunjung. Berkas baru baru diunggah setelah tombol Simpan diklik; berkas GPX lama dibersihkan otomatis setelah 7 hari.</p>
                                @error('home_gpx.gpx')<p class="field-error" id="home_gpx_gpx_error">{{ $message }}</p>@enderror
                            </div>

                            @if ($hasHomeGpx)
                                <label class="check">
                                    <input type="checkbox" name="home_gpx[remove_gpx]" value="1" @checked($hasOld && old('home_gpx.remove_gpx'))>
                                    <span>Hapus rute GPX beranda saat ini dan sembunyikan bagian ini</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <div>
                    <h2>Tampilan situs</h2>
                    <p class="panel__meta">Atur mode bawaan, font, dan pola latar. Pengunjung tetap bisa berganti mode gelap atau cerah lewat tombol di navigasi situs.</p>
                </div>
            </div>

            @php
                $appearanceDefaults = \App\Support\SiteSettings::appearanceDefaults();
                $appearance = array_merge($appearanceDefaults, $content['appearance'] ?? []);
                $fontPresets = \App\Support\SiteSettings::fontPresets();
                $modeValue = (string) old('appearance.default_mode', $appearance['default_mode']);
                $fontValue = (string) old('appearance.font', $appearance['font']);
                $patternChecked = $hasOld ? (bool) old('appearance.pattern') : (bool) $appearance['pattern'];
            @endphp

            <div class="form-grid">
                <div class="field">
                    <label for="appearance_default_mode">Mode bawaan</label>
                    <select id="appearance_default_mode" name="appearance[default_mode]" @error('appearance.default_mode') aria-invalid="true" aria-describedby="appearance_default_mode_error" @enderror>
                        <option value="dark" @selected($modeValue === 'dark')>Gelap</option>
                        <option value="light" @selected($modeValue === 'light')>Cerah</option>
                    </select>
                    <p class="field-hint">Mode yang dipakai pengunjung baru sebelum mereka memilih sendiri.</p>
                    @error('appearance.default_mode')<p class="field-error" id="appearance_default_mode_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="appearance_font">Font situs</label>
                    <select id="appearance_font" name="appearance[font]" @error('appearance.font') aria-invalid="true" aria-describedby="appearance_font_error" @enderror>
                        @foreach ($fontPresets as $fontKey => $fontPreset)
                            <option value="{{ $fontKey }}" @selected($fontValue === $fontKey)>{{ $fontPreset['label'] }}</option>
                        @endforeach
                    </select>
                    <p class="field-hint">Berlaku untuk judul dan teks isi di seluruh halaman publik serta panel anggota.</p>
                    @error('appearance.font')<p class="field-error" id="appearance_font_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <label class="check">
                        <input type="checkbox" name="appearance[pattern]" value="1" @checked($patternChecked)>
                        <span>Tampilkan pola kontur animasi di latar belakang situs</span>
                    </label>
                    <p class="field-hint">Kontur animasi tampil tipis di belakang seluruh halaman publik dan halaman masuk, mengikuti palet mode yang aktif, dan berhenti bergerak bila pengunjung memilih mode gerak minimal.</p>
                    @error('appearance.pattern')<p class="field-error" id="appearance_pattern_error">{{ $message }}</p>@enderror
                </div>

                @php
                    $silhouetteDefault = $appearanceDefaults['silhouette_color'] ?? '#c6b1ff';
                    $silhouetteOld = old('appearance.silhouette_color', $appearance['silhouette_color'] ?? $silhouetteDefault);
                    $silhouettePicker = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $silhouetteOld) === 1
                        ? strtolower((string) $silhouetteOld)
                        : $silhouetteDefault;
                @endphp

                <div class="field field--wide theme-field" data-theme-field>
                    <label for="appearance_silhouette_color">Warna siluet &amp; pola kontur</label>
                    <div class="theme-field__control">
                        <input type="color" value="{{ $silhouettePicker }}" data-theme-picker="silhouette" aria-label="Pilih warna siluet dan pola kontur">
                        <input id="appearance_silhouette_color" name="appearance[silhouette_color]" type="text" value="{{ $silhouetteOld }}" required maxlength="7" pattern="#[0-9a-fA-F]{6}" spellcheck="false" autocomplete="off" data-theme-hex="silhouette" @error('appearance.silhouette_color') aria-invalid="true" aria-describedby="appearance_silhouette_color_error" @enderror>
                    </div>
                    <p class="field-hint">Dipakai untuk pola kontur animasi di latar belakang dan garis rute pada visual hero beranda. Bawaan ungu #c6b1ff. Warna ini tampil di mode gelap maupun cerah.</p>
                    @error('appearance.silhouette_color')<p class="field-error" id="appearance_silhouette_color_error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <h2>Visi dan misi beranda</h2>
            </div>

            <div class="form-grid">
                <div class="field field--wide">
                    <label for="vision_title">Judul visi</label>
                    <input id="vision_title" name="vision[title]" type="text" value="{{ old('vision.title', $content['vision']['title']) }}" required maxlength="120" @error('vision.title') aria-invalid="true" aria-describedby="vision_title_error" @enderror>
                    <p class="field-hint">Tampil sebagai judul besar di bagian visi beranda. Usahakan singkat dan mudah diingat.</p>
                    @error('vision.title')<p class="field-error" id="vision_title_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <label for="vision_body">Isi visi</label>
                    <textarea id="vision_body" name="vision[body]" rows="3" required maxlength="600" @error('vision.body') aria-invalid="true" aria-describedby="vision_body_error" @enderror>{{ old('vision.body', $content['vision']['body']) }}</textarea>
                    @error('vision.body')<p class="field-error" id="vision_body_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <div class="repeater" data-repeater="mission">
                        <div class="repeater__head">
                            <h3>Misi komunitas</h3>
                            <p>Baris yang belum lengkap akan diabaikan saat disimpan. Tampil sebagai kartu bernomor di beranda.</p>
                        </div>
                        <div class="repeater__rows" data-repeater-rows>
                            @foreach ($missionRows as $index => $row)
                                <div class="repeater-row" data-repeater-row>
                                    <div class="field">
                                        <label for="mission_title_{{ $index }}">Judul misi</label>
                                        <input id="mission_title_{{ $index }}" name="mission_title[]" type="text" value="{{ $row['title'] }}" maxlength="80" placeholder="Contoh: Buka pintu untuk pemula">
                                    </div>
                                    <div class="field">
                                        <label for="mission_body_{{ $index }}">Penjelasan</label>
                                        <input id="mission_body_{{ $index }}" name="mission_body[]" type="text" value="{{ $row['body'] }}" maxlength="240" placeholder="Satu kalimat yang menjelaskan misi ini">
                                    </div>
                                    <button type="button" class="btn btn--ghost btn--xs repeater-row__remove" data-remove-row>Hapus baris</button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" class="btn btn--outline btn--sm" data-add-row="mission">
                            <x-icon name="plus" width="18" height="18" />
                            Tambah misi
                        </button>
                        <template id="mission-row-template">
                            <div class="repeater-row" data-repeater-row>
                                <div class="field">
                                    <label><span>Judul misi</span><input type="text" name="mission_title[]" maxlength="80" placeholder="Contoh: Buka pintu untuk pemula"></label>
                                </div>
                                <div class="field">
                                    <label><span>Penjelasan</span><input type="text" name="mission_body[]" maxlength="240" placeholder="Satu kalimat yang menjelaskan misi ini"></label>
                                </div>
                                <button type="button" class="btn btn--ghost btn--xs repeater-row__remove" data-remove-row>Hapus baris</button>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <h2>Cerita komunitas</h2>
            </div>

            <div class="form-grid">
                <div class="field field--wide">
                    <label for="about_title">Judul bagian tentang</label>
                    <input id="about_title" name="about[title]" type="text" value="{{ old('about.title', $content['about']['title']) }}" required maxlength="160" @error('about.title') aria-invalid="true" aria-describedby="about_title_error" @enderror>
                    @error('about.title')<p class="field-error" id="about_title_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <label for="about_body">Isi cerita</label>
                    <textarea id="about_body" name="about[body]" rows="6" required maxlength="4000" @error('about.body') aria-invalid="true" aria-describedby="about_body_error" @enderror>{{ old('about.body', $content['about']['body']) }}</textarea>
                    <p class="field-hint">Pisahkan paragraf dengan satu baris kosong.</p>
                    @error('about.body')<p class="field-error" id="about_body_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <label for="about_image_alt">Teks alternatif foto tentang</label>
                    <input id="about_image_alt" name="about[image_alt]" type="text" value="{{ old('about.image_alt', $content['about']['image_alt']) }}" required maxlength="160" @error('about.image_alt') aria-invalid="true" aria-describedby="about_image_alt_error" @enderror>
                    @error('about.image_alt')<p class="field-error" id="about_image_alt_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="about_image_credit">Kredit fotografer</label>
                    <input id="about_image_credit" name="about[image_credit]" type="text" value="{{ old('about.image_credit', $content['about']['image_credit'] ?? '') }}" maxlength="140" @error('about.image_credit') aria-invalid="true" aria-describedby="about_image_credit_error" @enderror>
                    @error('about.image_credit')<p class="field-error" id="about_image_credit_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="about_image_credit_url">Tautan sumber foto tentang</label>
                    <input id="about_image_credit_url" name="about[image_credit_url]" type="url" value="{{ old('about.image_credit_url', $content['about']['image_credit_url'] ?? '') }}" maxlength="255" placeholder="https://..." @error('about.image_credit_url') aria-invalid="true" aria-describedby="about_image_credit_url_error" @enderror>
                    @error('about.image_credit_url')<p class="field-error" id="about_image_credit_url_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <div class="upload-field" data-image-scope>
                        <div class="upload-field__preview">
                            <img src="{{ $content['about']['image_url'] }}" alt="Foto tentang saat ini" data-image-preview>
                        </div>
                        <div class="upload-field__body">
                            <div class="field">
                                <label for="about_image">Ganti foto tentang <span class="optional">(opsional)</span></label>
                                <input id="about_image" name="about[image]" type="file" accept="image/jpeg,image/png,image/webp" data-image-input data-crop @error('about.image') aria-invalid="true" aria-describedby="about_image_error" @enderror>
                                <p class="field-hint">Format JPG, PNG, atau WebP, maksimal 5 MB. Anda dapat memotong gambar setelah memilih berkas.</p>
                                @error('about.image')<p class="field-error" id="about_image_error">{{ $message }}</p>@enderror
                            </div>

                            <label class="check">
                                <input type="checkbox" name="about[remove_image]" value="1" @checked($hasOld && old('about.remove_image'))>
                                <span>Kembalikan ke foto tentang bawaan</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="field field--wide">
                    <div class="repeater" data-repeater="values">
                        <div class="repeater__head">
                            <h3>Nilai yang kami pegang</h3>
                            <p>Baris yang belum lengkap akan diabaikan saat disimpan.</p>
                        </div>
                        <div class="repeater__rows" data-repeater-rows>
                            @foreach ($valueRows as $index => $row)
                                <div class="repeater-row" data-repeater-row>
                                    <div class="field">
                                        <label for="values_title_{{ $index }}">Judul nilai</label>
                                        <input id="values_title_{{ $index }}" name="values_title[]" type="text" value="{{ $row['title'] }}" maxlength="80" placeholder="Contoh: Semua pace diterima">
                                    </div>
                                    <div class="field">
                                        <label for="values_body_{{ $index }}">Penjelasan</label>
                                        <input id="values_body_{{ $index }}" name="values_body[]" type="text" value="{{ $row['body'] }}" maxlength="240" placeholder="Satu kalimat yang menjelaskan nilai ini">
                                    </div>
                                    <button type="button" class="btn btn--ghost btn--xs repeater-row__remove" data-remove-row>Hapus baris</button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" class="btn btn--outline btn--sm" data-add-row="values">
                            <x-icon name="plus" width="18" height="18" />
                            Tambah nilai
                        </button>
                        <template id="values-row-template">
                            <div class="repeater-row" data-repeater-row>
                                <div class="field">
                                    <label><span>Judul nilai</span><input type="text" name="values_title[]" maxlength="80" placeholder="Contoh: Semua pace diterima"></label>
                                </div>
                                <div class="field">
                                    <label><span>Penjelasan</span><input type="text" name="values_body[]" maxlength="240" placeholder="Satu kalimat yang menjelaskan nilai ini"></label>
                                </div>
                                <button type="button" class="btn btn--ghost btn--xs repeater-row__remove" data-remove-row>Hapus baris</button>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <h2>Jadwal latihan mingguan</h2>
            </div>

            <div class="repeater" data-repeater="schedule">
                <div class="repeater__rows" data-repeater-rows>
                    @foreach ($scheduleRows as $index => $row)
                        <div class="repeater-row repeater-row--schedule" data-repeater-row>
                            <div class="field">
                                <label for="schedule_day_{{ $index }}">Hari</label>
                                <input id="schedule_day_{{ $index }}" name="schedule_day[]" type="text" value="{{ $row['day'] }}" maxlength="20" placeholder="Selasa">
                            </div>
                            <div class="field">
                                <label for="schedule_time_{{ $index }}">Jam</label>
                                <input id="schedule_time_{{ $index }}" name="schedule_time[]" type="text" value="{{ $row['time'] }}" maxlength="10" placeholder="05.30">
                            </div>
                            <div class="field">
                                <label for="schedule_place_{{ $index }}">Titik kumpul</label>
                                <input id="schedule_place_{{ $index }}" name="schedule_place[]" type="text" value="{{ $row['place'] }}" maxlength="100" placeholder="Gedung Sate">
                            </div>
                            <div class="field">
                                <label for="schedule_type_{{ $index }}">Jenis latihan</label>
                                <input id="schedule_type_{{ $index }}" name="schedule_type[]" type="text" value="{{ $row['type'] }}" maxlength="80" placeholder="Easy run 5 km">
                            </div>
                            <button type="button" class="btn btn--ghost btn--xs repeater-row__remove" data-remove-row>Hapus baris</button>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="btn btn--outline btn--sm" data-add-row="schedule">
                    <x-icon name="plus" width="18" height="18" />
                    Tambah jadwal
                </button>
                <template id="schedule-row-template">
                    <div class="repeater-row repeater-row--schedule" data-repeater-row>
                        <div class="field">
                            <label><span>Hari</span><input type="text" name="schedule_day[]" maxlength="20" placeholder="Selasa"></label>
                        </div>
                        <div class="field">
                            <label><span>Jam</span><input type="text" name="schedule_time[]" maxlength="10" placeholder="05.30"></label>
                        </div>
                        <div class="field">
                            <label><span>Titik kumpul</span><input type="text" name="schedule_place[]" maxlength="100" placeholder="Gedung Sate"></label>
                        </div>
                        <div class="field">
                            <label><span>Jenis latihan</span><input type="text" name="schedule_type[]" maxlength="80" placeholder="Easy run 5 km"></label>
                        </div>
                        <button type="button" class="btn btn--ghost btn--xs repeater-row__remove" data-remove-row>Hapus baris</button>
                    </div>
                </template>
            </div>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <h2>Pertanyaan yang sering ditanyakan</h2>
            </div>

            <div class="repeater" data-repeater="faq">
                <div class="repeater__rows" data-repeater-rows>
                    @foreach ($faqRows as $index => $row)
                        <div class="repeater-row repeater-row--faq" data-repeater-row>
                            <div class="field">
                                <label for="faq_question_{{ $index }}">Pertanyaan</label>
                                <input id="faq_question_{{ $index }}" name="faq_question[]" type="text" value="{{ $row['question'] }}" maxlength="160" placeholder="Contoh: Apakah pemula boleh ikut?">
                            </div>
                            <div class="field">
                                <label for="faq_answer_{{ $index }}">Jawaban</label>
                                <textarea id="faq_answer_{{ $index }}" name="faq_answer[]" rows="2" maxlength="500" placeholder="Jawaban singkat dan jelas">{{ $row['answer'] }}</textarea>
                            </div>
                            <button type="button" class="btn btn--ghost btn--xs repeater-row__remove" data-remove-row>Hapus baris</button>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="btn btn--outline btn--sm" data-add-row="faq">
                    <x-icon name="plus" width="18" height="18" />
                    Tambah pertanyaan
                </button>
                <template id="faq-row-template">
                    <div class="repeater-row repeater-row--faq" data-repeater-row>
                        <div class="field">
                            <label><span>Pertanyaan</span><input type="text" name="faq_question[]" maxlength="160" placeholder="Contoh: Apakah pemula boleh ikut?"></label>
                        </div>
                        <div class="field">
                            <label><span>Jawaban</span><textarea name="faq_answer[]" rows="2" maxlength="500" placeholder="Jawaban singkat dan jelas"></textarea></label>
                        </div>
                        <button type="button" class="btn btn--ghost btn--xs repeater-row__remove" data-remove-row>Hapus baris</button>
                    </div>
                </template>
            </div>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <div>
                    <h2>Warna situs</h2>
                    <p class="panel__meta">Palet mode gelap untuk semua halaman publik dan halaman masuk. Kode warna wajib heksadesimal 6 digit, contoh #c6b1ff.</p>
                </div>
            </div>

            @php
                $themeDefaults = \App\Support\SiteSettings::themeDefaults();
                $themeLabels = \App\Support\SiteSettings::themeLabels();
            @endphp

            <div class="theme-grid">
                @foreach ($themeLabels as $themeKey => $themeLabel)
                    @php
                        $themeDefault = $themeDefaults[$themeKey] ?? '#000000';
                        $themeOld = old("theme.$themeKey", $content['theme'][$themeKey] ?? $themeDefault);
                        $themePicker = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $themeOld) === 1
                            ? strtolower((string) $themeOld)
                            : $themeDefault;
                    @endphp
                    <div class="field theme-field" data-theme-field>
                        <label for="theme_{{ $themeKey }}">{{ $themeLabel }}</label>
                        <div class="theme-field__control">
                            <input type="color" value="{{ $themePicker }}" data-theme-picker="{{ $themeKey }}" aria-label="Pilih warna {{ $themeLabel }} mode gelap">
                            <input id="theme_{{ $themeKey }}" name="theme[{{ $themeKey }}]" type="text" value="{{ $themeOld }}" required maxlength="7" pattern="#[0-9a-fA-F]{6}" spellcheck="false" autocomplete="off" data-theme-hex="{{ $themeKey }}" @error("theme.$themeKey") aria-invalid="true" aria-describedby="theme_{{ $themeKey }}_error" @enderror>
                        </div>
                        @error("theme.$themeKey")<p class="field-error" id="theme_{{ $themeKey }}_error">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <div>
                    <h2>Warna situs mode cerah</h2>
                    <p class="panel__meta">Palet mode terang. Latar utama bawaan krem lembut; ubah bebas selama kontras teks tetap nyaman dibaca. Kode warna wajib heksadesimal 6 digit.</p>
                </div>
            </div>

            @php
                $themeLightDefaults = \App\Support\SiteSettings::themeLightDefaults();
                $themeLightColors = $content['theme_light'] ?? [];
            @endphp

            <div class="theme-grid">
                @foreach ($themeLabels as $themeKey => $themeLabel)
                    @php
                        $themeDefault = $themeLightDefaults[$themeKey] ?? '#ffffff';
                        $themeOld = old("theme_light.$themeKey", $themeLightColors[$themeKey] ?? $themeDefault);
                        $themePicker = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $themeOld) === 1
                            ? strtolower((string) $themeOld)
                            : $themeDefault;
                    @endphp
                    <div class="field theme-field" data-theme-field>
                        <label for="theme_light_{{ $themeKey }}">{{ $themeLabel }}</label>
                        <div class="theme-field__control">
                            <input type="color" value="{{ $themePicker }}" data-theme-picker="{{ $themeKey }}" aria-label="Pilih warna {{ $themeLabel }} mode cerah">
                            <input id="theme_light_{{ $themeKey }}" name="theme_light[{{ $themeKey }}]" type="text" value="{{ $themeOld }}" required maxlength="7" pattern="#[0-9a-fA-F]{6}" spellcheck="false" autocomplete="off" data-theme-hex="{{ $themeKey }}" @error("theme_light.$themeKey") aria-invalid="true" aria-describedby="theme_light_{{ $themeKey }}_error" @enderror>
                        </div>
                        @error("theme_light.$themeKey")<p class="field-error" id="theme_light_{{ $themeKey }}_error">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <h2>Kontak dan media sosial</h2>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="contact_email">Email</label>
                    <input id="contact_email" name="contact[email]" type="email" value="{{ old('contact.email', $content['contact']['email'] ?? '') }}" maxlength="120" @error('contact.email') aria-invalid="true" aria-describedby="contact_email_error" @enderror>
                    @error('contact.email')<p class="field-error" id="contact_email_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="contact_whatsapp">Nomor WhatsApp</label>
                    <input id="contact_whatsapp" name="contact[whatsapp]" type="text" value="{{ old('contact.whatsapp', $content['contact']['whatsapp'] ?? '') }}" required maxlength="30" placeholder="6281234567890" @error('contact.whatsapp') aria-invalid="true" aria-describedby="contact_whatsapp_error" @enderror>
                    <p class="field-hint">Gunakan format internasional tanpa tanda plus, contoh 6281234567890.</p>
                    @error('contact.whatsapp')<p class="field-error" id="contact_whatsapp_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="contact_instagram">Instagram</label>
                    <input id="contact_instagram" name="contact[instagram]" type="text" value="{{ old('contact.instagram', $content['contact']['instagram'] ?? '') }}" maxlength="255" placeholder="@gelombangrun" @error('contact.instagram') aria-invalid="true" aria-describedby="contact_instagram_error" @enderror>
                    @error('contact.instagram')<p class="field-error" id="contact_instagram_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="contact_youtube">YouTube</label>
                    <input id="contact_youtube" name="contact[youtube]" type="text" value="{{ old('contact.youtube', $content['contact']['youtube'] ?? '') }}" maxlength="255" placeholder="@gelombangrun" @error('contact.youtube') aria-invalid="true" aria-describedby="contact_youtube_error" @enderror>
                    @error('contact.youtube')<p class="field-error" id="contact_youtube_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="contact_x">X</label>
                    <input id="contact_x" name="contact[x]" type="text" value="{{ old('contact.x', $content['contact']['x'] ?? '') }}" maxlength="255" placeholder="@gelombangrun" @error('contact.x') aria-invalid="true" aria-describedby="contact_x_error" @enderror>
                    @error('contact.x')<p class="field-error" id="contact_x_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="contact_tiktok">TikTok</label>
                    <input id="contact_tiktok" name="contact[tiktok]" type="text" value="{{ old('contact.tiktok', $content['contact']['tiktok'] ?? '') }}" maxlength="255" placeholder="@gelombangrun" @error('contact.tiktok') aria-invalid="true" aria-describedby="contact_tiktok_error" @enderror>
                    @error('contact.tiktok')<p class="field-error" id="contact_tiktok_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <p class="field-hint">Untuk Instagram, YouTube, X, dan TikTok, isi nama pengguna (contoh @gelombangrun) atau tempel tautan profil lengkap. Ikon media sosial tampil di footer situs dan membuka akun di tab baru.</p>
                </div>

                <div class="field">
                    <label for="contact_strava">Nama klub Strava</label>
                    <input id="contact_strava" name="contact[strava]" type="text" value="{{ old('contact.strava', $content['contact']['strava'] ?? '') }}" maxlength="80" @error('contact.strava') aria-invalid="true" aria-describedby="contact_strava_error" @enderror>
                    @error('contact.strava')<p class="field-error" id="contact_strava_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <label for="contact_address">Alamat sekretariat</label>
                    <input id="contact_address" name="contact[address]" type="text" value="{{ old('contact.address', $content['contact']['address'] ?? '') }}" maxlength="200" @error('contact.address') aria-invalid="true" aria-describedby="contact_address_error" @enderror>
                    @error('contact.address')<p class="field-error" id="contact_address_error">{{ $message }}</p>@enderror
                </div>

                <div class="field field--wide">
                    <label for="contact_maps_url">Tautan peta</label>
                    <input id="contact_maps_url" name="contact[maps_url]" type="url" value="{{ old('contact.maps_url', $content['contact']['maps_url'] ?? '') }}" maxlength="255" placeholder="https://maps.google.com/?q=..." @error('contact.maps_url') aria-invalid="true" aria-describedby="contact_maps_url_error" @enderror>
                    @error('contact.maps_url')<p class="field-error" id="contact_maps_url_error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <div class="form-actions form-actions--admin">
            <button type="submit" class="btn btn--primary btn--lg">Simpan konten situs</button>
            <a class="btn btn--outline btn--lg" href="{{ route('admin.dashboard') }}">Batal</a>
        </div>
    </form>
@endsection
