@extends('layouts.admin')

@section('title', 'Ringkasan')
@section('heading', 'Ringkasan')

@section('content')
    <div class="admin-page-head admin-page-head--hero tile">
        <div class="admin-page-head__copy">
            <span class="admin-eyebrow"><x-icon name="activity" width="15" height="15" /> {{ now()->locale('id')->translatedFormat('l, j F Y') }}</span>
            <h1>Ringkasan hari ini</h1>
            <p>Data terbaru dari event, pendaftar, dan galeri {{ $site['brand']['site_name'] }}.</p>
        </div>
        <div class="admin-page-head__actions">
            <a class="btn btn--primary" href="{{ route('admin.event.create') }}">
                <x-icon name="plus" width="18" height="18" />
                Tambah event
            </a>
            <a class="btn btn--outline-light" href="{{ route('admin.cancellations.index') }}">
                <x-icon name="ban" width="18" height="18" />
                Pembatalan tiket
            </a>
        </div>
    </div>

    <div class="stat-cards">
        <article class="stat-card tile">
            <span class="stat-card__icon stat-card__icon--pink"><x-icon name="users" width="21" height="21" /></span>
            <p class="stat-card__label">Total pendaftar</p>
            <p class="stat-card__value">{{ number_format($stats['total_registrations'], 0, ',', '.') }}</p>
            <p class="stat-card__note"><span class="stat-card__trend"><x-icon name="trending-up" width="14" height="14" /> {{ $stats['new_this_month'] }} baru</span> masuk bulan ini</p>
        </article>
        <article class="stat-card tile">
            <span class="stat-card__icon stat-card__icon--amber"><x-icon name="clock" width="21" height="21" /></span>
            <p class="stat-card__label">Menunggu konfirmasi</p>
            <p class="stat-card__value">{{ number_format($stats['pending'], 0, ',', '.') }}</p>
            <p class="stat-card__note">{{ $stats['confirmed'] }} sudah dikonfirmasi, {{ $stats['review'] }} menunggu verifikasi bayar</p>
        </article>
        <article class="stat-card tile">
            <span class="stat-card__icon stat-card__icon--violet"><x-icon name="flag" width="21" height="21" /></span>
            <p class="stat-card__label">Event terbit</p>
            <p class="stat-card__value">{{ $stats['published_events'] }}</p>
            <p class="stat-card__note">dari {{ $stats['total_events'] }} event, {{ $stats['upcoming_events'] }} akan datang</p>
        </article>
        <article class="stat-card tile">
            <span class="stat-card__icon stat-card__icon--green"><x-icon name="credit-card" width="21" height="21" /></span>
            <p class="stat-card__label">Pembayaran lunas</p>
            <p class="stat-card__value">{{ number_format($stats['paid'], 0, ',', '.') }}</p>
            <p class="stat-card__note">{{ $stats['attended'] }} peserta tercatat hadir &middot; {{ $stats['photos'] }} foto galeri</p>
        </article>
    </div>

    <div class="admin-grid-2">
        <section class="panel tile">
            <div class="panel__head">
                <div>
                    <h2>Event akan datang</h2>
                    <p class="panel__meta">Pantau kapasitas dan sisa kursi.</p>
                </div>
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
                                @php
                                    $capacity = $event->quota > 0 ? min(100, (int) round(($event->activeCount() / $event->quota) * 100)) : 0;
                                @endphp
                                <tr>
                                    <td>
                                        <a class="table-title" href="{{ route('admin.event.edit', $event) }}">{{ $event->title }}</a>
                                        <span class="table-sub">{{ $event->location }}</span>
                                    </td>
                                    <td>
                                        <span class="table-strong">{{ $event->starts_at->locale('id')->translatedFormat('j M Y') }}</span>
                                        <span class="table-sub">{{ $event->starts_at->format('H.i') }} WIB</span>
                                    </td>
                                    <td>
                                        <span class="table-strong">{{ $event->activeCount() }} / {{ $event->quota }}</span>
                                        <span class="table-sub">{{ $event->remainingSeats() }} kursi tersisa</span>
                                        <span class="capacity-bar" aria-hidden="true"><span style="--capacity: {{ $capacity }}%"></span></span>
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
                <div>
                    <h2>Pendaftar terbaru</h2>
                    <p class="panel__meta">8 pendaftaran terakhir.</p>
                </div>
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
                                <p class="recent-list__meta">{{ $registration->event?->title ?? 'Event dihapus' }}<span aria-hidden="true"> &middot; </span>{{ $registration->created_at?->diffForHumans() }}</p>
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
                <div>
                    <h2>Event dengan pendaftar aktif terbanyak</h2>
                    <p class="panel__meta">Event terbit paling diminati.</p>
                </div>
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
                <div>
                    <h2>Status pendaftar</h2>
                    <p class="panel__meta">Distribusi status seluruh pendaftar.</p>
                </div>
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
