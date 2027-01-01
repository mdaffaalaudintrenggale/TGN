@extends('layouts.admin')

@section('title', 'Pendaftar')
@section('heading', 'Pendaftar')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Pendaftar event</h1>
            <p>Periksa data pelari, ubah status konfirmasi, dan ekspor daftar untuk kebutuhan race pack.</p>
        </div>
        <div class="admin-page-head__actions">
            <a class="btn btn--outline" href="{{ route('admin.cancellations.index') }}">
                <x-icon name="ban" width="18" height="18" />
                Pembatalan tiket
            </a>
            <a class="btn btn--primary" href="{{ route('admin.registrations.export', array_filter($filters, fn ($value) => $value !== '')) }}">
                <x-icon name="download" width="18" height="18" />
                Ekspor CSV
            </a>
        </div>
    </div>

    <div class="summary-chips" aria-label="Ringkasan status pendaftar sesuai filter">
        <a class="summary-chip {{ $filters['status'] === '' ? 'is-active' : '' }}" href="{{ route('admin.registrations.index', array_filter(['event_id' => $filters['event_id'], 'q' => $filters['q']])) }}">Semua <strong>{{ $summary->sum() }}</strong></a>
        @foreach ($statuses as $key => $label)
            <a class="summary-chip {{ $filters['status'] === $key ? 'is-active' : '' }}" href="{{ route('admin.registrations.index', array_filter(['event_id' => $filters['event_id'], 'q' => $filters['q'], 'status' => $key])) }}">{{ $label }} <strong>{{ $summary[$key] ?? 0 }}</strong></a>
        @endforeach
    </div>

    <form class="filter-form tile" method="GET" action="{{ route('admin.registrations.index') }}" aria-label="Filter pendaftar">
        <div class="field">
            <label for="filter-event">Event</label>
            <select id="filter-event" name="event_id">
                <option value="">Semua event</option>
                @foreach ($events as $event)
                    <option value="{{ $event->id }}" @selected((string) $event->id === $filters['event_id'])>{{ $event->title }} ({{ $event->starts_at->locale('id')->translatedFormat('j M Y') }})</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="filter-status">Status</label>
            <select id="filter-status" name="status">
                <option value="">Semua status</option>
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="filter-q">Cari pendaftar</label>
            <input id="filter-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Nama, email, kode tiket, atau WhatsApp">
        </div>
        <div class="filter-form__actions">
            <button type="submit" class="btn btn--primary">Terapkan</button>
            @if ($filters['event_id'] !== '' || $filters['status'] !== '' || $filters['q'] !== '')
                <a class="btn btn--outline" href="{{ route('admin.registrations.index') }}">Reset</a>
            @endif
        </div>
    </form>

    <section class="panel tile">
        <div class="panel__head">
            <h2>Daftar pendaftar</h2>
            <span class="panel__meta">{{ $registrations->total() }} pendaftar cocok</span>
        </div>

        @if ($registrations->isEmpty())
            <div class="empty-state empty-state--compact">
                <h3>Belum ada pendaftar yang cocok</h3>
                <p>Coba hapus sebagian filter. Pendaftar baru dari situs publik akan langsung muncul di sini.</p>
                <div class="empty-state__actions">
                    <a class="btn btn--outline" href="{{ route('admin.registrations.index') }}">Reset filter</a>
                </div>
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table admin-table--registrations">
                    <thead>
                        <tr>
                            <th scope="col">Kode</th>
                            <th scope="col">Pendaftar</th>
                            <th scope="col">Event</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Kontak</th>
                            <th scope="col">Pembayaran</th>
                            <th scope="col">Status</th>
                            <th scope="col"><span class="visually-hidden">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($registrations as $registration)
                            <tr>
                                <td>
                                    <a class="table-title" href="{{ route('registrations.ticket', $registration->code) }}" target="_blank" rel="noopener">{{ $registration->code }}</a>
                                    <span class="table-sub">{{ $registration->created_at?->locale('id')->translatedFormat('j M Y, H.i') }}</span>
                                </td>
                                <td>
                                    <span class="table-strong">{{ $registration->full_name }}</span>
                                    <span class="table-sub">{{ $registration->email }}</span>
                                    <span class="table-sub">IP: {{ $registration->ip_address ?? '-' }}</span>
                                    <span class="table-sub">Darurat: {{ $registration->emergency_name }}, {{ $registration->emergency_phone }}</span>
                                    @if ($registration->notes)
                                        <span class="table-sub">Catatan: {{ $registration->notes }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($registration->event)
                                        <a class="table-title" href="{{ route('admin.event.edit', $registration->event) }}">{{ $registration->event->title }}</a>
                                        <span class="table-sub">{{ $registration->event->starts_at->locale('id')->translatedFormat('j M Y') }}</span>
                                    @else
                                        <span class="table-sub">Event sudah dihapus</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="table-strong">{{ $registration->category ?? '-' }}</span>
                                    <span class="table-sub">Jersey {{ $registration->jersey_size ?? '-' }}</span>
                                </td>
                                <td>
                                    @if ($registration->phone)
                                        <a class="table-title" href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $registration->phone) }}" target="_blank" rel="noopener">{{ $registration->phone }}</a>
                                    @else
                                        <span class="table-sub">-</span>
                                    @endif
                                    <span class="table-sub">{{ $registration->gender ?? 'Gender belum diisi' }}</span>
                                </td>
                                <td>
                                    <span class="tag tag--{{ $registration->payment_status === 'paid' ? 'open' : ($registration->payment_status === 'review' ? 'warn' : 'muted') }}">{{ $registration->paymentStatusLabel() }}</span>
                                    <span class="table-sub">{{ $registration->paymentMethodLabel() }}</span>
                                    @if ($registration->participantNumberLabel())
                                        <span class="table-sub">No. peserta: {{ $registration->participantNumberLabel() }}</span>
                                    @endif
                                    @if ($registration->payment_reference)
                                        <span class="table-sub">Ref: {{ $registration->payment_reference }}</span>
                                    @endif
                                    @if ($registration->paid_at)
                                        <span class="table-sub">Bayar: {{ $registration->paid_at->locale('id')->translatedFormat('j M Y, H.i') }}</span>
                                    @endif
                                    @if ($registration->ticket_email_sent_at)
                                        <span class="table-sub">Email tiket: {{ $registration->ticket_email_sent_at->locale('id')->translatedFormat('j M Y, H.i') }}</span>
                                    @endif
                                    @if ($registration->payment_proof_url)
                                        <span class="table-sub"><a class="table-title" href="{{ $registration->payment_proof_url }}" target="_blank" rel="noopener">Lihat bukti bayar</a></span>
                                    @endif
                                    @if (! $registration->isPaid() || $registration->participant_number === null)
                                        <form class="status-form" method="POST" action="{{ route('admin.registrations.verify', $registration) }}">
                                            @csrf
                                            <button type="submit" class="btn btn--outline btn--xs">Verifikasi pembayaran</button>
                                        </form>
                                    @endif
                                </td>
                                <td>
                                    <span class="tag tag--{{ $registration->status === 'pending' ? 'warn' : ($registration->status === 'cancelled' ? 'muted' : 'open') }}">{{ $registration->statusLabel() }}</span>
                                    <form class="status-form" method="POST" action="{{ route('admin.registrations.update', $registration) }}">
                                        @csrf
                                        @method('PATCH')
                                        <label class="visually-hidden" for="status-{{ $registration->id }}">Ubah status {{ $registration->full_name }}</label>
                                        <select id="status-{{ $registration->id }}" name="status">
                                            @foreach ($statuses as $key => $label)
                                                <option value="{{ $key }}" @selected($registration->status === $key)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn--outline btn--xs">Simpan</button>
                                    </form>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.registrations.destroy', $registration) }}" data-confirm="Hapus pendaftaran {{ $registration->full_name }} ({{ $registration->code }})? Tindakan ini tidak bisa dibatalkan.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn--danger btn--xs">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('partials.pagination', ['paginator' => $registrations])
        @endif
    </section>
@endsection
