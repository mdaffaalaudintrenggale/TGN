@extends('layouts.admin')

@section('title', 'Pembatalan Tiket')
@section('heading', 'Pembatalan Tiket')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Pembatalan tiket</h1>
            <p>Batalkan tiket event berdasarkan ID pendaftaran atau alamat IP pendaftar, lalu pantau riwayat pembatalannya.</p>
        </div>
        <div class="admin-page-head__actions">
            <a class="btn btn--outline" href="{{ route('admin.registrations.index') }}">
                <x-icon name="users" width="18" height="18" />
                Lihat pendaftar
            </a>
        </div>
    </div>

    <div class="stat-cards stat-cards--compact">
        <article class="stat-card tile">
            <span class="stat-card__icon stat-card__icon--pink"><x-icon name="ban" width="20" height="20" /></span>
            <p class="stat-card__label">Total tiket dibatalkan</p>
            <p class="stat-card__value">{{ number_format($summary['cancelled'], 0, ',', '.') }}</p>
            <p class="stat-card__note">{{ $summary['cancelled_this_month'] }} dibatalkan bulan ini</p>
        </article>
        <article class="stat-card tile">
            <span class="stat-card__icon stat-card__icon--amber"><x-icon name="shield" width="20" height="20" /></span>
            <p class="stat-card__label">IP dengan pembatalan</p>
            <p class="stat-card__value">{{ number_format($summary['unique_ips'], 0, ',', '.') }}</p>
            <p class="stat-card__note">Alamat IP tercatat otomatis saat mendaftar</p>
        </article>
        <article class="stat-card tile">
            <span class="stat-card__icon stat-card__icon--green"><x-icon name="ticket" width="20" height="20" /></span>
            <p class="stat-card__label">Tiket aktif</p>
            <p class="stat-card__value">{{ number_format($summary['active'], 0, ',', '.') }}</p>
            <p class="stat-card__note">Pendaftar menunggu atau terkonfirmasi</p>
        </article>
    </div>

    <div class="admin-grid-cancel">
        <section class="panel tile">
            <div class="panel__head">
                <div>
                    <h2>Batalkan tiket</h2>
                    <p class="panel__meta">Pilih metode pembatalan lalu isi ID atau IP.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.cancellations.cancel') }}" class="admin-form cancel-form">
                @csrf

                <div class="field">
                    <label for="cancel-mode">Metode pembatalan</label>
                    <select id="cancel-mode" name="mode" required @error('mode') aria-invalid="true" aria-describedby="cancel-mode_error" @enderror>
                        <option value="id" @selected(old('mode', 'id') === 'id')>Berdasarkan ID pendaftaran</option>
                        <option value="ip" @selected(old('mode') === 'ip')>Berdasarkan alamat IP</option>
                    </select>
                    @error('mode')<p class="field-error" id="cancel-mode_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="cancel-identifier">ID pendaftaran atau alamat IP</label>
                    <input id="cancel-identifier" name="identifier" type="text" value="{{ old('identifier') }}" required maxlength="100" placeholder="Contoh: 42 atau 192.168.1.10" autocomplete="off" spellcheck="false" @error('identifier') aria-invalid="true" aria-describedby="cancel-identifier_error" @enderror>
                    <p class="field-hint">Mode ID membatalkan satu tiket. Mode IP membatalkan semua tiket aktif yang terdaftar dari alamat IP tersebut.</p>
                    @error('identifier')<p class="field-error" id="cancel-identifier_error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="cancel-reason">Alasan pembatalan <span class="optional">(opsional)</span></label>
                    <input id="cancel-reason" name="reason" type="text" value="{{ old('reason') }}" maxlength="255" placeholder="Contoh: duplikat pendaftaran atau permintaan peserta" @error('reason') aria-invalid="true" aria-describedby="cancel-reason_error" @enderror>
                    @error('reason')<p class="field-error" id="cancel-reason_error">{{ $message }}</p>@enderror
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn--danger">
                        <x-icon name="ban" width="18" height="18" />
                        Batalkan tiket
                    </button>
                </div>
            </form>
        </section>

        <section class="panel tile">
            <div class="panel__head">
                <div>
                    <h2>IP sering dibatalkan</h2>
                    <p class="panel__meta">Ringkasan alamat IP dari tiket yang dibatalkan.</p>
                </div>
            </div>

            @if ($recentCancelledIps->isEmpty())
                <div class="empty-state empty-state--compact">
                    <h3>Belum ada data IP</h3>
                    <p>Alamat IP akan tercatat saat peserta mendaftar lewat formulir publik.</p>
                </div>
            @else
                <ul class="ip-list">
                    @foreach ($recentCancelledIps as $row)
                        <li>
                            <span class="ip-list__icon"><x-icon name="map-pin" width="16" height="16" /></span>
                            <span class="ip-list__address">{{ $row->ip_address }}</span>
                            <span class="tag tag--muted">{{ $row->total }} tiket</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <section class="panel tile">
        <div class="panel__head">
            <div>
                <h2>Daftar tiket dibatalkan</h2>
                <p class="panel__meta">{{ $cancelled->total() }} tiket dibatalkan cocok dengan filter.</p>
            </div>
        </div>

        <form class="filter-form filter-form--single" method="GET" action="{{ route('admin.cancellations.index') }}" aria-label="Cari tiket dibatalkan">
            <div class="field">
                <label for="cancel-filter-q">Cari ID, kode, nama, email, atau IP</label>
                <input id="cancel-filter-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Contoh: 42, GR-ABC234, atau 192.168.1.10">
            </div>
            <div class="filter-form__actions">
                <button type="submit" class="btn btn--primary">Cari</button>
                @if ($filters['q'] !== '' || $filters['ip'] !== '')
                    <a class="btn btn--outline" href="{{ route('admin.cancellations.index') }}">Reset</a>
                @endif
            </div>
        </form>

        @if ($cancelled->isEmpty())
            <div class="empty-state empty-state--compact">
                <h3>Belum ada tiket dibatalkan</h3>
                <p>Tiket yang dibatalkan lewat formulir di atas atau dari daftar pendaftar akan tampil di sini.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Peserta</th>
                            <th scope="col">Event</th>
                            <th scope="col">IP</th>
                            <th scope="col">Dibatalkan</th>
                            <th scope="col">Alasan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($cancelled as $registration)
                            <tr>
                                <td>
                                    <span class="table-strong">#{{ $registration->id }}</span>
                                    <span class="table-sub">{{ $registration->code }}</span>
                                </td>
                                <td>
                                    <span class="table-title">{{ $registration->full_name }}</span>
                                    <span class="table-sub">{{ $registration->email }}</span>
                                </td>
                                <td>
                                    @if ($registration->event)
                                        <a class="table-title" href="{{ route('admin.event.edit', $registration->event) }}">{{ $registration->event->title }}</a>
                                    @else
                                        <span class="table-sub">Event sudah dihapus</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="table-strong">{{ $registration->ip_address ?? '-' }}</span>
                                </td>
                                <td>
                                    <span class="table-strong">{{ $registration->cancelled_at?->locale('id')->translatedFormat('j M Y, H.i') ?? '-' }}</span>
                                    <span class="table-sub">{{ $registration->updated_at?->diffForHumans() }}</span>
                                </td>
                                <td>
                                    <span class="table-sub">{{ $registration->cancellation_reason ?? '-' }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('partials.pagination', ['paginator' => $cancelled])
        @endif
    </section>
@endsection
