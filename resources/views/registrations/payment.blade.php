@extends('layouts.public')

@php
    $regCopy = $copy;
    $globalCopy = $site['copy']['global'];
    $paymentCopy = \App\Support\SiteSettings::copyDefaults()['registration'];
    $copy = array_merge($paymentCopy, $regCopy);
    $qrisImage = $payment['qris_image_url'] ?? null;
    $merchantName = trim((string) ($payment['qris_merchant_name'] ?? ''));
    $bankAccounts = array_values(array_filter($payment['bank_accounts'] ?? [], fn ($row) => is_array($row) && trim((string) ($row['account_number'] ?? '')) !== ''));
    $instructions = trim((string) ($payment['instructions'] ?? ''));
    $isPaid = $registration->isPaid();
    $isReview = ($registration->payment_status ?? 'unpaid') === \App\Models\Registration::PAYMENT_REVIEW;
    $isFailed = ($registration->payment_status ?? 'unpaid') === \App\Models\Registration::PAYMENT_FAILED;
@endphp

@section('title', str_replace(':code', $registration->code, $copy['payment_meta_title']).' | '.$site['brand']['site_name'])

@section('content')
    <section class="reg-section payment-section">
        <div class="container">
            <nav class="breadcrumb" aria-label="Jejak navigasi">
                <a href="{{ route('home') }}">{{ $globalCopy['nav_home'] }}</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('events.index') }}">{{ $globalCopy['nav_events'] }}</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('events.show', $registration->event->slug) }}">{{ $registration->event->title }}</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ $copy['payment_crumb'] }}</span>
            </nav>

            @if (session('registered'))
                <div class="ticket-success" role="status">
                    <x-icon name="check" />
                    <p><strong>Formulir terkirim.</strong> Selesaikan pembayaran agar tiket dan nomor peserta Anda terbit.</p>
                </div>
            @endif

            <div class="reg-grid payment-grid">
                <aside class="reg-aside tile" aria-label="Ringkasan pembayaran">
                    <div class="reg-aside__head">
                        <span class="tag">{{ $registration->event->category }}</span>
                        <span class="tag tag--{{ $isPaid ? 'open' : ($isFailed ? 'muted' : 'warn') }}">{{ $registration->paymentStatusLabel() }}</span>
                    </div>

                    <h1>{{ $copy['payment_title'] }}</h1>
                    <p class="reg-aside__excerpt">{{ $registration->event->title }}</p>

                    <dl class="reg-facts">
                        <div>
                            <dt><x-icon name="ticket" width="16" height="16" /> {{ $copy['ticket_code_label'] }}</dt>
                            <dd><strong>{{ $registration->code }}</strong></dd>
                        </div>
                        <div>
                            <dt><x-icon name="user" width="16" height="16" /> {{ $copy['ticket_runner'] }}</dt>
                            <dd>{{ $registration->full_name }}</dd>
                        </div>
                        <div>
                            <dt><x-icon name="calendar" width="16" height="16" /> {{ $copy['ticket_cost'] }}</dt>
                            <dd class="reg-facts__price">{{ $registration->event->priceLabel() }}</dd>
                        </div>
                        <div>
                            <dt><x-icon name="credit-card" width="16" height="16" /> {{ $copy['payment_status_label'] }}</dt>
                            <dd>{{ $registration->paymentStatusLabel() }}</dd>
                        </div>
                    </dl>

                    <a class="text-link" href="{{ route('registrations.ticket', $registration->code) }}">{{ $copy['payment_back_ticket'] }}</a>
                </aside>

                <div class="payment-main">
                    @if (session('success'))
                        <div class="ticket-success" role="status">
                            <x-icon name="check" />
                            <p>{{ session('success') }}</p>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="form-alert" role="alert">
                            <x-icon name="alert" />
                            <div><p>{{ session('error') }}</p></div>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="form-alert" role="alert">
                            <x-icon name="alert" />
                            <div>
                                <p><strong>Ada {{ $errors->count() }} isian yang perlu diperbaiki.</strong></p>
                                <p>{{ $errors->first() }}</p>
                            </div>
                        </div>
                    @endif

                    @if ($isPaid)
                        <section class="card payment-card">
                            <div class="payment-state payment-state--paid">
                                <span class="payment-state__icon"><x-icon name="check" width="22" height="22" /></span>
                                <div>
                                    <h2>{{ $copy['payment_paid_title'] }}</h2>
                                    <p>{{ $copy['payment_paid_body'] }}</p>
                                </div>
                            </div>
                            <div class="payment-actions">
                                <a class="btn btn--primary" href="{{ route('registrations.ticket', $registration->code) }}">
                                    {{ $copy['payment_back_ticket'] }}
                                    <x-icon name="arrow-right" width="18" height="18" />
                                </a>
                            </div>
                        </section>
                    @else
                        @if ($isReview)
                            <section class="card payment-card">
                                <div class="payment-state">
                                    <span class="payment-state__icon"><x-icon name="clock" width="22" height="22" /></span>
                                    <div>
                                        <h2>{{ $copy['payment_review_title'] }}</h2>
                                        <p>{{ $copy['payment_review_body'] }}</p>
                                    </div>
                                </div>
                            </section>
                        @elseif ($isFailed)
                            <section class="card payment-card">
                                <div class="form-alert" role="alert">
                                    <x-icon name="alert" />
                                    <div>
                                        <p><strong>{{ $copy['payment_failed_title'] }}</strong></p>
                                        <p>{{ $copy['payment_failed_body'] }}</p>
                                    </div>
                                </div>
                            </section>
                        @endif

                        <section class="card payment-card">
                            <div class="payment-card__head">
                                <p class="payment-card__amount-label">{{ $copy['payment_amount_label'] }}</p>
                                <p class="payment-card__amount">{{ $registration->event->priceLabel() }}</p>
                                <p class="payment-card__intro">{{ $copy['payment_intro'] }}</p>
                            </div>

                            @if ($midtransEnabled)
                                <form method="POST" action="{{ route('payment.midtrans', $registration->code) }}" class="payment-midtrans">
                                    @csrf
                                    <button type="submit" class="btn btn--primary btn--lg btn--block">
                                        <x-icon name="credit-card" width="18" height="18" />
                                        {{ $copy['payment_midtrans_submit'] }}
                                    </button>
                                    <p class="field-hint">QRIS, e-wallet, VA, atau kartu diproses otomatis oleh Midtrans.</p>
                                </form>
                            @endif

                            <div class="payment-methods">
                                <article class="payment-method" aria-labelledby="qris-title">
                                    <h2 id="qris-title">{{ $copy['payment_qris_title'] }}</h2>
                                    <p>{{ $copy['payment_qris_note'] }}</p>

                                    @if ($qrisImage)
                                        <figure class="payment-qris">
                                            <img src="{{ $qrisImage }}" alt="QRIS {{ $merchantName !== '' ? $merchantName : $site['brand']['site_name'] }}" width="240" height="240" loading="lazy" decoding="async">
                                            @if ($merchantName !== '')
                                                <figcaption>{{ $merchantName }}</figcaption>
                                            @endif
                                        </figure>
                                    @else
                                        <p class="payment-empty">{{ $copy['payment_qris_empty'] }}</p>
                                    @endif
                                </article>

                                <article class="payment-method" aria-labelledby="bank-title">
                                    <h2 id="bank-title">{{ $copy['payment_bank_title'] }}</h2>
                                    <p>{{ $copy['payment_bank_note'] }}</p>

                                    @if ($bankAccounts !== [])
                                        <ul class="bank-list">
                                            @foreach ($bankAccounts as $account)
                                                <li class="bank-item">
                                                    <div>
                                                        <span class="bank-item__bank">{{ $account['bank'] ?? 'Bank' }}</span>
                                                        <strong class="bank-item__number">{{ $account['account_number'] ?? '' }}</strong>
                                                        <span class="bank-item__holder">{{ $account['account_name'] ?? '' }}</span>
                                                    </div>
                                                    <button type="button" class="btn btn--outline btn--xs" data-copy-code="{{ $account['account_number'] ?? '' }}" data-copy-done="Nomor rekening tersalin" data-copy-manual="Salin manual: ">
                                                        <x-icon name="copy" width="16" height="16" />
                                                        <span>{{ $copy['payment_copy_account'] }}</span>
                                                    </button>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <p class="payment-empty">{{ $copy['payment_bank_empty'] }}</p>
                                    @endif
                                </article>
                            </div>

                            @if ($instructions !== '')
                                <div class="payment-instructions">
                                    <h2>{{ $copy['payment_instructions_title'] }}</h2>
                                    <p>{!! nl2br(e($instructions)) !!}</p>
                                </div>
                            @endif
                        </section>

                        <section class="card payment-card" aria-labelledby="payment-proof-title">
                            <div class="payment-card__head">
                                <h2 id="payment-proof-title">{{ $copy['payment_proof_title'] }}</h2>
                                <p>{{ $copy['payment_proof_note'] }}</p>
                            </div>

                            <form method="POST" action="{{ route('payment.proof', $registration->code) }}" enctype="multipart/form-data" class="form">
                                @csrf
                                <div class="field">
                                    <label for="payment-proof">{{ $copy['payment_proof_label'] }}</label>
                                    <input id="payment-proof" name="proof" type="file" accept="image/jpeg,image/png,image/webp" required @error('proof') aria-invalid="true" aria-describedby="payment-proof-error" @enderror>
                                    @error('proof')<p class="field-error" id="payment-proof-error">{{ $message }}</p>@enderror
                                </div>
                                <div class="form-actions">
                                    <button type="submit" class="btn btn--primary btn--lg">
                                        {{ $copy['payment_proof_submit'] }}
                                        <x-icon name="arrow-right" width="18" height="18" />
                                    </button>
                                </div>
                            </form>
                        </section>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
