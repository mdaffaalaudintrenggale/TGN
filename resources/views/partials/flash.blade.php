@if (session('success'))
    <div class="flash flash--success" role="status" data-flash data-flash-autohide="6000">
        <x-icon name="check" />
        <p>{{ session('success') }}</p>
        <button type="button" class="flash__close" data-flash-dismiss aria-label="Tutup pemberitahuan">
            <x-icon name="close" width="17" height="17" />
        </button>
    </div>
@endif

@if (session('error'))
    <div class="flash flash--error" role="alert" data-flash data-flash-autohide="6000">
        <x-icon name="alert" />
        <p>{{ session('error') }}</p>
        <button type="button" class="flash__close" data-flash-dismiss aria-label="Tutup pemberitahuan">
            <x-icon name="close" width="17" height="17" />
        </button>
    </div>
@endif
