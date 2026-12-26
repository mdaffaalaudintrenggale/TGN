@extends('layouts.admin')

@section('title', 'Ringkasan')
@section('heading', 'Ringkasan')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Ringkasan hari ini</h1>
            <p>Data terbaru dari event, pendaftar, dan galeri {{ $site['brand']['site_name'] }}.</p>
        </div>
        <div class="admin-page-head__actions">
            <a class="btn btn--primary" href="{{ route('admin.event.create') }}">
                <x-icon name="plus" width="18" height="18" />
                Tambah event
            </a>
        </div>
    </div>

    <div class="stat-cards">
        <article class="stat-card tile">
            <p class="stat-card__label">Total pendaftar</p>
            <p class="stat-card__value">{{ number_format($stats['total_registrations'], 0, ',', '.') }}</p>
            <p class="stat-card__note">{{ $stats['new_this_month'] }} masuk bulan ini</p>
        </article>
        <article class="stat-card tile">
            <p class="stat-card__label">Menunggu konfirmasi</p>
            <p class="stat-card__value">{{ number_format($stats['pending'], 0, ',', '.') }}</p>
            <p class="stat-card__note">{{ $stats['confirmed'] }} sudah dikonfirmasi</p>
        </article>
        <article class="stat-card tile">
            <p class="stat-card__label">Event terbit</p>
            <p class="stat-card__value">{{ $stats['published_events'] }}</p>
            <p class="stat-card__note">dari {{ $stats['total_events'] }} event, {{ $stats['upcoming_events'] }} akan datang</p>
        </article>
        <article class="stat-card tile">
            <p class="stat-card__label">Foto galeri</p>
            <p class="stat-card__value">{{ $stats['photos'] }}</p>
            <p class="stat-card__note">{{ $stats['attended'] }} peserta tercatat hadir</p>
        </article>
    </div>

    <div class="admin-grid-2">
        <section class="panel tile">
            <div class="panel__head">
                <h2>Event akan datang</h2>
                <a class="text-link" href="{{ route('admin.event.index', ['waktu' => 'upcoming']) }}">Kelola event</a>
            </div>

            @if ($upcomingEvents->isEmpty())
                <div class="empty-state empty-state--compact">
                    <h3>Belum ada event akan datang</h3>
                    <p>Terbitkan event baru agar tampil di halaman publik.</p>
                </div>
            @else
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col">Event</th>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Peserta</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($upcomingEvents as $event)
                                <tr>
                                    <td>
                                        <a class="table-title" href="{{ route('admin.event.edit', $event) }}">{{ $event->title }}</a>
                                        <span class="table-sub">{{ $event->location }}</span>
                                    </td>
                                    <td>{{ $event->starts_at->locale('id')->translatedFormat('j M Y') }}, {{ $event->starts_at->format('H.i') }}</td>
                                    <td>
                                        <span class="table-strong">{{ $event->activeCount() }} / {{ $event->quota }}</span>
                                        <span class="table-sub">{{ $event->remainingSeats() }} kursi tersisa</span>
                                    </td>
                                    <td>
                                        <a class="btn btn--outline btn--xs" href="{{ route('admin.registrations.index', ['event_id' => $event->id]) }}">Pendaftar</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <h2>Pendaftar terbaru</h2>
                <a class="text-link" href="{{ route('admin.registrations.index') }}">Semua pendaftar</a>
            </div>

            @if ($recentRegistrations->isEmpty())
                <div class="empty-state empty-state--compact">
                    <h3>Belum ada pendaftar</h3>
                    <p>Pendaftaran dari situs publik akan muncul di sini.</p>
                </div>
            @else
                <ul class="recent-list">
                    @foreach ($recentRegistrations as $registration)
                        <li>
                            <span class="admin-avatar admin-avatar--sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($registration->full_name, 0, 1)) }}</span>
                            <div class="recent-list__body">
                                <p class="recent-list__name">{{ $registration->full_name }}</p>
                                <p class="recent-list__meta">{{ $registration->event?->title ?? 'Event dihapus' }}<span aria-hidden="true">, </span>{{ $registration->created_at?->diffForHumans() }}</p>
                            </div>
                            <span class="tag tag--{{ $registration->status === 'pending' ? 'warn' : ($registration->status === 'cancelled' ? 'muted' : 'open') }}">{{ $registration->statusLabel() }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <div class="admin-grid-2">
        <section class="panel tile">
            <div class="panel__head">
                <h2>Event dengan pendaftar aktif terbanyak</h2>
            </div>
            <ol class="rank-list">
                @forelse ($topEvents as $event)
                    <li>
                        <span class="rank-list__number">{{ $loop->iteration }}</span>
                        <div class="rank-list__body">
                            <a class="table-title" href="{{ route('admin.event.edit', $event) }}">{{ $event->title }}</a>
                            <span class="table-sub">{{ $event->starts_at->locale('id')->translatedFormat('j F Y') }}</span>
                        </div>
                        <span class="rank-list__value">{{ $event->activeCount() }}</span>
                    </li>
                @empty
                    <li class="rank-list__empty">Belum ada event terbit.</li>
                @endforelse
            </ol>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <h2>Status pendaftar</h2>
            </div>
            <dl class="status-summary">
                <div>
                    <dt>Menunggu konfirmasi</dt>
                    <dd>{{ $stats['pending'] }}</dd>
                </div>
                <div>
                    <dt>Terkonfirmasi</dt>
                    <dd>{{ $stats['confirmed'] }}</dd>
                </div>
                <div>
                    <dt>Sudah hadir</dt>
                    <dd>{{ $stats['attended'] }}</dd>
                </div>
                <div>
                    <dt>Dibatalkan</dt>
                    <dd>{{ $stats['cancelled'] }}</dd>
                </div>
            </dl>
            <a class="btn btn--outline btn--block" href="{{ route('admin.registrations.index', ['status' => 'pending']) }}">Tinjau yang menunggu konfirmasi</a>
        </section>
    </div>
@endsection
