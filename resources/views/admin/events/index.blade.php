@extends('layouts.admin')

@section('title', 'Event')
@section('heading', 'Event')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Daftar event</h1>
            <p>Buat, sunting, terbitkan, atau arsipkan event lari. Draf tidak tampil di situs publik.</p>
        </div>
        <div class="admin-page-head__actions">
            <a class="btn btn--primary" href="{{ route('admin.event.create') }}">
                <x-icon name="plus" width="18" height="18" />
                Tambah event
            </a>
        </div>
    </div>

    <div class="summary-chips" aria-label="Ringkasan jumlah event">
        <span class="summary-chip">Semua <strong>{{ $counts['all'] }}</strong></span>
        <span class="summary-chip">Terbit <strong>{{ $counts['published'] }}</strong></span>
        <span class="summary-chip">Draf <strong>{{ $counts['draft'] }}</strong></span>
    </div>

    <form class="filter-form tile" method="GET" action="{{ route('admin.event.index') }}" aria-label="Filter event">
        <div class="field">
            <label for="filter-q">Cari event</label>
            <input id="filter-q" type="search" name="q" value="{{ $search }}" placeholder="Judul, lokasi, atau kategori">
        </div>
        <div class="field">
            <label for="filter-status">Status</label>
            <select id="filter-status" name="status">
                <option value="">Semua status</option>
                <option value="published" @selected($status === 'published')>Terbit</option>
                <option value="draft" @selected($status === 'draft')>Draf</option>
            </select>
        </div>
        <div class="field">
            <label for="filter-waktu">Waktu</label>
            <select id="filter-waktu" name="waktu">
                <option value="">Semua waktu</option>
                <option value="upcoming" @selected($waktu === 'upcoming')>Akan datang</option>
                <option value="past" @selected($waktu === 'past')>Sudah berlangsung</option>
            </select>
        </div>
        <div class="filter-form__actions">
            <button type="submit" class="btn btn--primary">Terapkan</button>
            @if ($search !== '' || $status !== '' || $waktu !== '')
                <a class="btn btn--outline" href="{{ route('admin.event.index') }}">Reset</a>
            @endif
        </div>
    </form>

    <section class="panel tile">
        <div class="panel__head">
            <h2>Hasil</h2>
            <span class="panel__meta">{{ $events->total() }} event cocok</span>
        </div>

        @if ($events->isEmpty())
            <div class="empty-state empty-state--compact">
                <h3>Tidak ada event yang cocok</h3>
                <p>Coba longgarkan filter atau buat event baru untuk jadwal berikutnya.</p>
                <div class="empty-state__actions">
                    <a class="btn btn--outline" href="{{ route('admin.event.index') }}">Reset filter</a>
                    <a class="btn btn--primary" href="{{ route('admin.event.create') }}">Tambah event</a>
                </div>
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table admin-table--events">
                    <thead>
                        <tr>
                            <th scope="col">Event</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Status</th>
                            <th scope="col">Pendaftaran</th>
                            <th scope="col">Harga</th>
                            <th scope="col"><span class="visually-hidden">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($events as $event)
                            @php
                                $state = $event->registrationState();
                            @endphp
                            <tr>
                                <td>
                                    <a class="table-title" href="{{ route('admin.event.edit', $event) }}">{{ $event->title }}</a>
                                    <span class="table-sub">{{ $event->category }}, {{ $event->location }}@if ($event->hasGpx()) &middot; Rute GPX siap @endif</span>
                                </td>
                                <td>
                                    <span class="table-strong">{{ $event->starts_at->locale('id')->translatedFormat('j M Y') }}</span>
                                    <span class="table-sub">{{ $event->starts_at->format('H.i') }} WIB</span>
                                </td>
                                <td>
                                    <span class="tag tag--{{ $event->status === 'published' ? 'open' : 'muted' }}">{{ $event->status === 'published' ? 'Terbit' : 'Draf' }}</span>
                                    @if ($event->featured)
                                        <span class="tag tag--warn">Unggulan</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="table-strong">{{ $event->activeCount() }} / {{ $event->quota }}</span>
                                    <span class="table-sub">{{ $event->isPast() ? 'Sudah lewat' : ($event->registration_open ? ($state === 'full' ? 'Kuota penuh' : 'Dibuka') : 'Ditutup') }}</span>
                                </td>
                                <td>{{ $event->priceLabel() }}</td>
                                <td>
                                    <div class="table-actions">
                                        @if ($event->status === 'published')
                                            <a class="btn btn--ghost btn--xs" href="{{ route('events.show', $event->slug) }}" target="_blank" rel="noopener">Lihat</a>
                                        @endif
                                        <a class="btn btn--outline btn--xs" href="{{ route('admin.event.edit', $event) }}">Edit</a>
                                        <form method="POST" action="{{ route('admin.event.destroy', $event) }}" data-confirm="Hapus event &quot;{{ $event->title }}&quot;? Semua pendaftaran dan kaitannya di galeri juga akan ikut terhapus. Tindakan ini tidak bisa dibatalkan.">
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

            @include('partials.pagination', ['paginator' => $events])
        @endif
    </section>
@endsection
