@extends('layouts.admin')

@section('title', 'Anggota')
@section('heading', 'Anggota')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Anggota komunitas</h1>
            <p>Akun peserta yang terdaftar di panel anggota, lengkap dengan jumlah tiket event yang tertaut.</p>
        </div>
        <div class="admin-page-head__actions">
            <a class="btn btn--outline" href="{{ route('admin.registrations.index') }}">Lihat pendaftar</a>
            <a class="btn btn--primary" href="{{ route('admin.members.create') }}">
                <x-icon name="plus" width="18" height="18" />
                Tambah anggota
            </a>
        </div>
    </div>

    <div class="summary-chips" aria-label="Ringkasan anggota">
        <span class="summary-chip {{ $search === '' ? 'is-active' : '' }}">Semua <strong>{{ $counts['all'] }}</strong></span>
        <span class="summary-chip">Punya tiket <strong>{{ $counts['linked'] }}</strong></span>
        <span class="summary-chip">Baru bulan ini <strong>{{ $counts['new'] }}</strong></span>
    </div>

    <form class="filter-form filter-form--single tile" method="GET" action="{{ route('admin.members.index') }}" aria-label="Cari anggota">
        <div class="field">
            <label for="filter-q">Cari anggota</label>
            <input id="filter-q" type="search" name="q" value="{{ $search }}" placeholder="Nama, email, WhatsApp, atau kota">
        </div>
        <div class="filter-form__actions">
            <button type="submit" class="btn btn--primary">Terapkan</button>
            @if ($search !== '')
                <a class="btn btn--outline" href="{{ route('admin.members.index') }}">Reset</a>
            @endif
        </div>
    </form>

    <section class="panel tile">
        <div class="panel__head">
            <h2>Daftar anggota</h2>
            <span class="panel__meta">{{ $members->total() }} anggota cocok</span>
        </div>

        @if ($members->isEmpty())
            <div class="empty-state empty-state--compact">
                <h3>Belum ada anggota yang cocok</h3>
                <p>Anggota baru muncul di sini setelah mendaftar lewat halaman panel anggota di situs publik.</p>
                <div class="empty-state__actions">
                    @if ($search !== '')
                        <a class="btn btn--outline" href="{{ route('admin.members.index') }}">Reset pencarian</a>
                    @else
                        <a class="btn btn--primary" href="{{ route('admin.members.create') }}">Tambah anggota</a>
                        <a class="btn btn--outline" href="{{ route('admin.event.index') }}">Lihat event</a>
                    @endif
                </div>
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Anggota</th>
                            <th scope="col">Kontak</th>
                            <th scope="col">Kota</th>
                            <th scope="col">Tiket</th>
                            <th scope="col">Terdaftar</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($members as $member)
                            <tr>
                                <td>
                                    <span class="table-strong">{{ $member->name }}</span>
                                    <span class="table-sub">{{ $member->email }}</span>
                                </td>
                                <td>
                                    @if ($member->phone)
                                        <a class="table-title" href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $member->phone) }}" target="_blank" rel="noopener">{{ $member->phone }}</a>
                                    @else
                                        <span class="table-sub">Belum diisi</span>
                                    @endif
                                </td>
                                <td>{{ $member->city ?: '-' }}</td>
                                <td>
                                    <span class="table-strong">{{ $member->registrations_count }} tertaut</span>
                                    <span class="table-sub">{{ $member->active_registrations_count }} aktif</span>
                                </td>
                                <td>
                                    <span class="table-strong">{{ $member->created_at?->locale('id')->translatedFormat('j M Y') }}</span>
                                    <span class="table-sub">{{ $member->created_at?->format('H.i') }} WIB</span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a class="btn btn--outline btn--xs" href="{{ route('admin.members.edit', $member) }}">Ubah</a>
                                        <form method="POST" action="{{ route('admin.members.destroy', $member) }}" data-confirm="Hapus anggota &quot;{{ $member->name }}&quot;? Riwayat pendaftaran event tetap tersimpan tanpa tautan akun. Tindakan ini tidak bisa dibatalkan.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn--danger btn--xs">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('partials.pagination', ['paginator' => $members])
        @endif
    </section>
@endsection
