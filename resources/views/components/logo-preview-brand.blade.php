@props(['src' => null, 'name' => ''])

<span {{ $attributes->merge(['class' => 'logo-preview__brand']) }}>
    <img class="logo-preview__logo" data-logo-preview-img @if ($src) src="{{ $src }}" @endif alt="" @if (! $src) hidden @endif>
    <span class="logo-preview__mark" data-logo-preview-mark aria-hidden="true" @if ($src) hidden @endif>
        <svg viewBox="0 0 24 24" fill="none" focusable="false">
            <path d="M3 9c3-4 6-4 9 0s6 4 9 0" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
            <path d="M3 15c3-4 6-4 9 0s6 4 9 0" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
        </svg>
    </span>
    <span class="logo-preview__name" data-logo-preview-name>{{ $name }}</span>
</span>
