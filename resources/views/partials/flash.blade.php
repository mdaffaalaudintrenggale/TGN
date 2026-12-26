@if (session('success'))
    <div class="flash flash--success" role="status">
        <x-icon name="check" />
        <p>{{ session('success') }}</p>
    </div>
@endif

@if (session('error'))
    <div class="flash flash--error" role="alert">
        <x-icon name="alert" />
        <p>{{ session('error') }}</p>
    </div>
@endif
