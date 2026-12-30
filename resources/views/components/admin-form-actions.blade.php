@props([
    'cancelUrl' => null,
    'icon' => null,
    'sticky' => false,
])

<div
    {{ $attributes->class([
        'form-actions',
        'form-actions--admin',
        'form-actions--sticky' => $sticky,
    ]) }}
    role="group"
    aria-label="Aksi formulir"
>
    <button type="submit" class="btn btn--primary btn--lg">
        @if ($icon)
            <x-icon :name="$icon" width="18" height="18" />
        @endif
        {{ $slot }}
    </button>

    @if ($cancelUrl)
        <a class="btn btn--outline btn--lg" href="{{ $cancelUrl }}">Batal</a>
    @endif
</div>
