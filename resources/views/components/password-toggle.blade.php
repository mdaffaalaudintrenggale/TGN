@props(['target'])

<button
    type="button"
    class="password-toggle"
    data-password-toggle
    aria-controls="{{ $target }}"
    aria-label="Tampilkan kata sandi"
    aria-pressed="false"
>
    <span class="password-toggle__icon password-toggle__icon--show" aria-hidden="true">
        <x-icon name="eye" width="19" height="19" />
    </span>
    <span class="password-toggle__icon password-toggle__icon--hide" aria-hidden="true">
        <x-icon name="eye-off" width="19" height="19" />
    </span>
</button>
