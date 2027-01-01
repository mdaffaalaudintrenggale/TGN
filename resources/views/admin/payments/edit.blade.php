@extends('layouts.admin')

@section('title', 'Pembayaran')
@section('heading', 'Pembayaran')

@php
    $hasOld = session()->hasOldInput();
    $qrisUrl = $payment['qris_image_url'] ?? null;
    $removeQris = $hasOld && (bool) old('remove_qris');
    $previewQris = $removeQris ? null : $qrisUrl;

    $bankRows = $hasOld
        ? collect(old('bank_number', []))->map(fn ($number, $index) => [
            'bank' => (string) old("bank_name.$index", ''),
            'account_number' => (string) $number,
            'account_name' => (string) old("bank_holder.$index", ''),
        ])->values()->all()
        : ($payment['bank_accounts'] ?? []);

    if ($bankRows === []) {
        $bankRows = [['bank' => '', 'account_number' => '', 'account_name' => '']];
    }
@endphp

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Pengaturan pembayaran</h1>
            <p>Atur gambar QRIS, rekening bank, dan instruksi pembayaran yang tampil setelah peserta mengirim formulir pendaftaran.</p>
        </div>
        <div class="admin-page-head__actions">
            <a class="btn btn--outline" href="{{ route('admin.registrations.index') }}">Lihat pendaftar</a>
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

    <form method="POST" action="{{ route('admin.payments.update') }}" enctype="multipart/form-data" class="admin-form">
        @csrf
        @method('PUT')

        <x-admin-form-actions :cancel-url="route('admin.dashboard')" sticky>
            Simpan pengaturan pembayaran
        </x-admin-form-actions>

        <section class="panel tile">
            <div class="panel__head">
                <div>
                    <h2>QRIS</h2>
                    <p class="panel__note">Unggah gambar QRIS statis milik panitia. Peserta akan melihat gambar ini di halaman pembayaran.</p>
                </div>
            </div>

            <div class="form-grid">
                <div class="field field--wide">
                    <div class="upload-field" data-image-scope>
                        @if ($previewQris)
                            <figure class="upload-field__preview">
                                <img src="{{ $previewQris }}" alt="Pratinjau QRIS" width="240" height="240" data-image-preview>
                            </figure>
                        @else
                            <figure class="upload-field__preview" hidden>
                                <img src="" alt="Pratinjau QRIS" width="240" height="240" data-image-preview>
                            </figure>
                        @endif

                        <div class="upload-field__control">
                            <label for="qris_image">{{ $qrisUrl ? 'Ganti gambar QRIS' : 'Unggah gambar QRIS' }} <span class="optional">(opsional)</span></label>
                            <input id="qris_image" name="qris_image" type="file" accept="image/jpeg,image/png,image/webp" data-image-input @error('qris_image') aria-invalid="true" aria-describedby="qris_image_error" @enderror>
                            <p class="field-hint">Format JPG, PNG, atau WebP, maksimal 5 MB. Gunakan gambar QRIS yang tajam agar mudah dipindai.</p>
                            @error('qris_image')<p class="field-error" id="qris_image_error">{{ $message }}</p>@enderror

                            @if ($qrisUrl)
                                <label class="check">
                                    <input type="checkbox" name="remove_qris" value="1" @checked($hasOld && old('remove_qris'))>
                                    <span>Hapus gambar QRIS saat ini</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="field">
                    <label for="qris_merchant_name">Nama merchant QRIS</label>
                    <input id="qris_merchant_name" name="qris_merchant_name" type="text" value="{{ old('qris_merchant_name', $payment['qris_merchant_name'] ?? '') }}" maxlength="100" placeholder="Contoh: Gelombang Run" @error('qris_merchant_name') aria-invalid="true" aria-describedby="qris_merchant_name_error" @enderror>
                    <p class="field-hint">Ditampilkan di bawah gambar QRIS.</p>
                    @error('qris_merchant_name')<p class="field-error" id="qris_merchant_name_error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <div>
                    <h2>Rekening bank</h2>
                    <p class="panel__note">Tambahkan satu atau lebih rekening tujuan transfer. Baris yang belum lengkap akan diabaikan saat disimpan.</p>
                </div>
            </div>

            <div class="field field--wide">
                <div class="repeater" data-repeater="bank">
                    <div class="repeater__rows" data-repeater-rows>
                        @foreach ($bankRows as $index => $row)
                            <div class="repeater-row" data-repeater-row>
                                <div class="field">
                                    <label for="bank_name_{{ $index }}">Nama bank</label>
                                    <input id="bank_name_{{ $index }}" name="bank_name[]" type="text" value="{{ $row['bank'] }}" maxlength="60" placeholder="Contoh: BCA">
                                </div>
                                <div class="field">
                                    <label for="bank_number_{{ $index }}">Nomor rekening</label>
                                    <input id="bank_number_{{ $index }}" name="bank_number[]" type="text" value="{{ $row['account_number'] }}" maxlength="60" placeholder="Contoh: 1234567890">
                                </div>
                                <div class="field">
                                    <label for="bank_holder_{{ $index }}">Atas nama</label>
                                    <input id="bank_holder_{{ $index }}" name="bank_holder[]" type="text" value="{{ $row['account_name'] }}" maxlength="100" placeholder="Contoh: Gelombang Run">
                                </div>
                                <button type="button" class="btn btn--ghost btn--xs repeater-row__remove" data-remove-row>Hapus baris</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn--outline btn--sm" data-add-row="bank">
                        <x-icon name="plus" width="18" height="18" />
                        Tambah rekening
                    </button>
                    <template id="bank-row-template">
                        <div class="repeater-row" data-repeater-row>
                            <div class="field">
                                <label><span>Nama bank</span><input type="text" name="bank_name[]" maxlength="60" placeholder="Contoh: BCA"></label>
                            </div>
                            <div class="field">
                                <label><span>Nomor rekening</span><input type="text" name="bank_number[]" maxlength="60" placeholder="Contoh: 1234567890"></label>
                            </div>
                            <div class="field">
                                <label><span>Atas nama</span><input type="text" name="bank_holder[]" maxlength="100" placeholder="Contoh: Gelombang Run"></label>
                            </div>
                            <button type="button" class="btn btn--ghost btn--xs repeater-row__remove" data-remove-row>Hapus baris</button>
                        </div>
                    </template>
                </div>
            </div>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <div>
                    <h2>Instruksi pembayaran</h2>
                </div>
            </div>

            <div class="form-grid">
                <div class="field field--wide">
                    <label for="instructions">Langkah pembayaran</label>
                    <textarea id="instructions" name="instructions" rows="5" maxlength="2000" placeholder="Tuliskan langkah pembayaran yang mudah diikuti peserta." @error('instructions') aria-invalid="true" aria-describedby="instructions_error" @enderror>{{ old('instructions', $payment['instructions'] ?? '') }}</textarea>
                    <p class="field-hint">Tampil di halaman pembayaran setelah pilihan QRIS dan transfer bank.</p>
                    @error('instructions')<p class="field-error" id="instructions_error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <div class="form-actions form-actions--admin">
            <button type="submit" class="btn btn--primary btn--lg">Simpan pengaturan pembayaran</button>
            <a class="btn btn--outline btn--lg" href="{{ route('admin.dashboard') }}">Batal</a>
        </div>
    </form>
@endsection
