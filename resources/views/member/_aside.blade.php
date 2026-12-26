@php
    $memberUser = $user ?? auth()->user();
    $memberCopy = $site['copy']['member'];
@endphp

<aside class="member-aside" aria-label="Navigasi panel anggota">
    <div class="member-user tile">
        <span class="member-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($memberUser->name ?? 'A', 0, 1)) }}</span>
        <div class="member-user__body">
            <p class="member-user__name">{{ $memberUser->name ?? 'Anggota' }}</p>
            <p class="member-user__email">{{ $memberUser->email ?? '' }}</p>
        </div>
    </div>

    <nav class="member-nav tile" aria-label="Menu panel anggota">
        <a class="member-nav__link {{ request()->routeIs('member.dashboard') ? 'is-active' : '' }}" href="{{ route('member.dashboard') }}" @if (request()->routeIs('member.dashboard')) aria-current="page" @endif>
            <x-icon name="grid" width="18" height="18" />
            <span>{{ $memberCopy['nav_tickets'] }}</span>
        </a>
        <a class="member-nav__link {{ request()->routeIs('member.profile.*') ? 'is-active' : '' }}" href="{{ route('member.profile.edit') }}" @if (request()->routeIs('member.profile.*')) aria-current="page" @endif>
            <x-icon name="user" width="18" height="18" />
            <span>{{ $memberCopy['nav_profile'] }}</span>
        </a>
        <a class="member-nav__link" href="{{ route('events.index') }}">
            <x-icon name="flag" width="18" height="18" />
            <span>{{ $memberCopy['nav_events'] }}</span>
        </a>
        <form method="POST" action="{{ route('member.logout') }}" class="member-nav__form">
            @csrf
            <button type="submit" class="member-nav__link member-nav__button">
                <x-icon name="logout" width="18" height="18" />
                <span>{{ $memberCopy['nav_logout'] }}</span>
            </button>
        </form>
    </nav>
</aside>
