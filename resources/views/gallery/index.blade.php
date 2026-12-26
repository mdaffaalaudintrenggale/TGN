@extends('layouts.public')

@section('title', $site['copy']['gallery']['meta_title'].' | '.$site['brand']['site_name'])
@section('meta_description', $site['copy']['gallery']['meta_description'])

@section('content')
    @php
        $galleryCopy = $site['copy']['gallery'];
    @endphp

    <section class="page-head">
        <div class="container page-head__inner">
            <div class="page-head__copy">
                <h1>{{ $galleryCopy['head_title'] }}</h1>
                <p>{{ $galleryCopy['head_body'] }}</p>
            </div>
            <div class="page-head__art" aria-hidden="true">
                <span class="page-head__number">{{ $totalPhotos }}</span>
                <span class="page-head__caption">{{ $galleryCopy['stat_caption'] }}</span>
            </div>
        </div>
    </section>

    <section class="section section--gallery-page">
        <div class="container">
            <div class="filter-bar">
                <div class="filter-group" role="group" aria-label="Filter album foto">
                    <a class="chip {{ $activeAlbum === '' ? 'is-active' : '' }}" href="{{ route('gallery.index') }}" @if ($activeAlbum === '') aria-current="true" @endif>
                        {{ $galleryCopy['filter_all'] }}
                        <span class="chip__count">{{ $totalPhotos }}</span>
                    </a>
                    @foreach ($albums as $album)
                        <a class="chip {{ $activeAlbum === $album->album ? 'is-active' : '' }}" href="{{ route('gallery.index', ['album' => $album->album]) }}" @if ($activeAlbum === $album->album) aria-current="true" @endif>
                            {{ $album->album }}
                            <span class="chip__count">{{ $album->total }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <p class="result-line" role="status">{{ $galleryCopy['result_prefix'] }} {{ $photos->count() }} {{ $galleryCopy['result_unit'] }}{{ $activeAlbum !== '' ? ' '.$galleryCopy['result_from_album'].' '.$activeAlbum : ' '.$galleryCopy['result_from_albums'].' '.$albums->count().' '.$galleryCopy['result_album_unit'] }}.</p>

            @if ($photos->isEmpty())
                <div class="empty-state tile">
                    <h2>{{ $galleryCopy['empty_title'] }}</h2>
                    <p>{{ $galleryCopy['empty_body'] }}</p>
                    <a class="btn btn--primary" href="{{ route('gallery.index') }}">{{ $galleryCopy['empty_cta'] }}</a>
                </div>
            @else
                <div class="gallery-masonry">
                    @foreach ($photos as $photo)
                        <figure class="gallery-item">
                            <a class="gallery-item__button"
                               href="{{ $photo->image_url }}"
                               data-gallery-item
                               data-src="{{ $photo->image_url }}"
                               data-title="{{ $photo->title }}"
                               data-caption="{{ $photo->caption }}"
                               data-album="{{ $photo->album }}"
                               data-credit="{{ $photo->creditLabel() }}"
                               data-credit-url="{{ $photo->credit_url }}"
                               aria-label="Perbesar foto: {{ $photo->title }}">
                                <img src="{{ $photo->image_url }}" alt="{{ $photo->title }}" width="{{ $photo->width ?? 1600 }}" height="{{ $photo->height ?? 1067 }}" loading="lazy" decoding="async">
                                <span class="gallery-item__zoom" aria-hidden="true">
                                    <x-icon name="image" width="18" height="18" />
                                </span>
                            </a>
                            <figcaption>
                                <span class="gallery-item__title">{{ $photo->title }}</span>
                                <span class="gallery-item__meta">
                                    {{ $photo->album }}@if ($photo->event), {{ $photo->event->title }}@endif
                                </span>
                                @if ($photo->creditLabel() !== '')
                                    <span class="gallery-item__credit">{{ $galleryCopy['photo_prefix'] }} {{ $photo->creditLabel() }}</span>
                                @endif
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <dialog class="lightbox" id="lightbox" aria-labelledby="lightbox-title" data-photo-prefix="{{ $galleryCopy['photo_prefix'] }}">
        <div class="lightbox__panel">
            <button type="button" class="lightbox__close" data-lightbox-close aria-label="Tutup foto">
                <x-icon name="close" />
            </button>

            <figure class="lightbox__figure">
                <img src="" alt="" data-lightbox-image>
                <figcaption class="lightbox__caption">
                    <h2 id="lightbox-title" data-lightbox-title></h2>
                    <p data-lightbox-caption></p>
                    <p class="lightbox__meta">
                        <span data-lightbox-album></span>
                        <a href="#" target="_blank" rel="noopener noreferrer" data-lightbox-credit></a>
                    </p>
                </figcaption>
            </figure>

            <div class="lightbox__nav">
                <button type="button" class="btn btn--outline btn--sm" data-lightbox-prev>
                    <x-icon name="arrow-left" width="18" height="18" />
                    {{ $galleryCopy['lightbox_prev'] }}
                </button>
                <button type="button" class="btn btn--outline btn--sm" data-lightbox-next>
                    {{ $galleryCopy['lightbox_next'] }}
                    <x-icon name="arrow-right" width="18" height="18" />
                </button>
            </div>
        </div>
    </dialog>
@endsection
