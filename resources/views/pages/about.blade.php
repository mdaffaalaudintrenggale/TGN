@extends('layouts.public')

@section('title', $site['copy']['about']['meta_title'].' | '.$site['brand']['site_name'])
@section('meta_description', $site['copy']['about']['meta_description'])
@section('body_class', 'page-about')

@section('content')
    @php
        $copy = $site['copy'];
        $aboutCopy = $copy['about'];
        $instagram = trim((string) ($site['contact']['instagram'] ?? ''));
        $strava = trim((string) ($site['contact']['strava'] ?? ''));
        $whatsapp = preg_replace('/[^0-9]/', '', (string) ($site['contact']['whatsapp'] ?? ''));
        $email = trim((string) ($site['contact']['email'] ?? ''));

        $accounts = [];

        if ($instagram !== '') {
            $accounts[] = [
                'label' => 'Instagram',
                'value' => $instagram,
                'note' => $aboutCopy['instagram_note'],
                'href' => 'https://instagram.com/'.ltrim($instagram, '@'),
                'icon' => 'instagram',
            ];
        }

        if ($strava !== '') {
            $accounts[] = [
                'label' => 'Strava',
                'value' => $strava,
                'note' => $aboutCopy['strava_note'],
                'href' => null,
                'icon' => 'heart',
            ];
        }

        if ($whatsapp !== '') {
            $accounts[] = [
                'label' => 'WhatsApp',
                'value' => str_starts_with($whatsapp, '62') ? '+'.$whatsapp : $whatsapp,
                'note' => $aboutCopy['whatsapp_note'],
                'href' => 'https://wa.me/'.$whatsapp,
                'icon' => 'whatsapp',
            ];
        }

        if ($email !== '') {
            $accounts[] = [
                'label' => 'Email',
                'value' => $email,
                'note' => $aboutCopy['email_note'],
                'href' => 'mailto:'.$email,
                'icon' => 'mail',
            ];
        }
    @endphp

    <section class="rv-page-head rv-page-head--about">
        <div class="wrap">
            <h1 class="rv-about-title">
                <span class="rv-heading__eyebrow">{{ $aboutCopy['head_eyebrow'] }}</span>
                {{ $site['about']['title'] }}
            </h1>

            <div class="rv-about-lead">
                <div class="rv-about-lead__body">
                    @foreach (preg_split('/\R\R+/', trim($site['about']['body'])) as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>

                <dl class="rv-stats" aria-label="Angka komunitas saat ini">
                    <div class="rv-stat">
                        <dt>{{ $aboutCopy['stat_participants'] }}</dt>
                        <dd>{{ number_format($stats['participants'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="rv-stat">
                        <dt>{{ $aboutCopy['stat_events'] }}</dt>
                        <dd>{{ $stats['published_events'] }}</dd>
                    </div>
                    <div class="rv-stat">
                        <dt>{{ $aboutCopy['stat_photos'] }}</dt>
                        <dd>{{ $stats['photos'] }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </section>

    <section class="section rv-about-page">
        <div class="wrap">
            <figure class="rv-about-wide">
                <img src="{{ $site['about']['image_url'] }}" alt="{{ $site['about']['image_alt'] }}" width="1600" height="1034" decoding="async">
                <figcaption>
                    <span>{{ $site['about']['image_alt'] }}</span>
                    @if (! empty($site['about']['image_credit']))
                        <span>
                            {{ $aboutCopy['photo_prefix'] }}
                            @if (! empty($site['about']['image_credit_url']))
                                <a href="{{ $site['about']['image_credit_url'] }}" target="_blank" rel="noopener noreferrer">{{ $site['about']['image_credit'] }}</a>
                            @else
                                {{ $site['about']['image_credit'] }}
                            @endif
                        </span>
                    @endif
                </figcaption>
            </figure>

            <div class="rv-heading">
                <h2 class="rv-heading__title">
                    <span class="rv-heading__eyebrow">{{ $aboutCopy['principles_eyebrow'] }}</span>
                    {{ $aboutCopy['principles_title'] }}
                </h2>
                <p>{{ $aboutCopy['principles_body'] }}</p>
            </div>

            <div class="rv-values">
                @foreach ($site['about']['values'] as $value)
                    <article class="rv-value">
                        <span class="rv-value__number">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }} /</span>
                        <div>
                            <h3>{{ $value['title'] }}</h3>
                            <p>{{ $value['body'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section rv-accounts" id="akun">
        <div class="wrap">
            <div class="rv-heading">
                <h2 class="rv-heading__title">
                    <span class="rv-heading__eyebrow">{{ $aboutCopy['accounts_eyebrow'] }}</span>
                    {{ $aboutCopy['accounts_title'] }}
                </h2>
                <p>{{ $aboutCopy['accounts_body'] }}</p>
            </div>

            @if (! empty($accounts))
                <div class="rv-account-grid">
                    @foreach ($accounts as $account)
                        @if ($account['href'])
                            <a class="rv-account" href="{{ $account['href'] }}" @if (str_starts_with($account['href'], 'http')) target="_blank" rel="noopener" @endif>
                                <span class="rv-account__top">
                                    <span class="rv-account__icon" aria-hidden="true"><x-icon :name="$account['icon']" width="20" height="20" /></span>
                                    <x-icon name="external" width="16" height="16" />
                                </span>
                                <span class="rv-account__label">{{ $account['label'] }}</span>
                                <strong>{{ $account['value'] }}</strong>
                                <span class="rv-account__note">{{ $account['note'] }}</span>
                            </a>
                        @else
                            <article class="rv-account">
                                <span class="rv-account__top">
                                    <span class="rv-account__icon" aria-hidden="true"><x-icon :name="$account['icon']" width="20" height="20" /></span>
                                </span>
                                <span class="rv-account__label">{{ $account['label'] }}</span>
                                <strong>{{ $account['value'] }}</strong>
                                <span class="rv-account__note">{{ $account['note'] }}</span>
                            </article>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="section rv-contact" id="kontak">
        <div class="wrap rv-contact__grid">
            <div class="rv-contact__copy">
                <h2 class="rv-heading__title">
                    <span class="rv-heading__eyebrow">{{ $aboutCopy['contact_eyebrow'] }}</span>
                    {{ $aboutCopy['contact_title'] }}
                </h2>
                <p>{{ $aboutCopy['contact_body'] }}</p>
                @if ($whatsapp !== '')
                    <a class="btn btn--primary btn--lg" href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener">
                        {{ $aboutCopy['contact_cta'] }}
                        <x-icon name="external" width="18" height="18" />
                    </a>
                @endif
            </div>

            <dl class="rv-contact__list">
                @if ($email !== '')
                    <div>
                        <dt>Email</dt>
                        <dd><a href="mailto:{{ $email }}">{{ $email }}</a></dd>
                    </div>
                @endif
                @if ($whatsapp !== '')
                    <div>
                        <dt>WhatsApp</dt>
                        <dd><a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener">{{ str_starts_with($whatsapp, '62') ? '+'.$whatsapp : $whatsapp }}</a></dd>
                    </div>
                @endif
                @if ($instagram !== '')
                    <div>
                        <dt>Instagram</dt>
                        <dd><a href="https://instagram.com/{{ ltrim($instagram, '@') }}" target="_blank" rel="noopener">{{ $instagram }}</a></dd>
                    </div>
                @endif
                @if ($strava !== '')
                    <div>
                        <dt>Strava</dt>
                        <dd>{{ $strava }}</dd>
                    </div>
                @endif
                @if (! empty($site['contact']['address']))
                    <div>
                        <dt>Alamat</dt>
                        <dd>{{ $site['contact']['address'] }}</dd>
                    </div>
                @endif
                @if (! empty($site['contact']['maps_url']))
                    <div>
                        <dt>Peta</dt>
                        <dd><a href="{{ $site['contact']['maps_url'] }}" target="_blank" rel="noopener">{{ $aboutCopy['contact_maps_link'] }}</a></dd>
                    </div>
                @endif
            </dl>
        </div>
    </section>
@endsection
