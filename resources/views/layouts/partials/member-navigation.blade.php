@php
    $links = [
        ['Dashboard', 'member.dashboard', 'member.dashboard', 'm3 11 9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z'],
        ['My Membership', 'member.memberships.index', 'member.memberships.*', 'M5 5h14v14H5zM8 9h8M8 13h6'],
        ['Requests', 'member.membership-requests.index', 'member.membership-requests.*', 'M6 3h9l3 3v15H6zM9 12h6M9 16h4'],
        ['Attendance', 'member.attendance.index', 'member.attendance.*', 'M5 4h14v17H5zM8 9h8M8 13l2 2 4-4'],
        ['Gym Occupancy', 'member.gym-occupancy.index', 'member.gym-occupancy.*', 'M4 4v16h16M9 16v-4m5 4V7m5 9v-6'],
        ['Gym Hours', 'member.operating-schedules.index', 'member.operating-schedules.*', 'M20 12a8 8 0 1 1-16 0 8 8 0 0 1 16 0ZM12 7v5l3 2'],
        ['Payments', 'member.payments.index', 'member.payments.*', 'M3 5h18v14H3zM3 10h18M7 15h4'],
        ['My Concerns', 'member.concerns.index', 'member.concerns.*', 'M4 5h16v11H9l-5 4V5zM8 9h8M8 12h5'],
        ['Notifications', 'member.notifications.index', 'member.notifications.*', 'M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4'],
    ];
@endphp

<nav class="member-sidebar-nav" aria-label="Member navigation">
    @include('layouts.partials.sidebar-brand', ['dashboardRoute' => 'member.dashboard'])
    @foreach ($links as [$label, $destination, $activeRoute, $icon])
        <a href="{{ route($destination) }}" @if (request()->routeIs($activeRoute)) aria-current="page" @endif>
            <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg>
            <span>{{ $label }}</span>
        </a>
    @endforeach

    <div class="sidebar-bottom-actions">
        <a href="{{ route('member.activity-logs.index') }}" @if (request()->routeIs('member.activity-logs.*')) aria-current="page" @endif>
            <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5zM8 8h8M8 12h5M8 16h8"/></svg>
            <span>Activity logs</span>
        </a>
        <a href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.edit')) aria-current="page" @endif>
            <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1"/></svg>
            <span>Settings</span>
        </a>
        <form method="post" action="{{ route('logout') }}" class="sidebar-logout-form" data-confirm="true" data-confirm-title="Log out?" data-confirm-message="You will be signed out of SmartGym Operations." data-confirm-label="Log out">
            @csrf
            <button type="submit">
                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5v16h5M14 8l4 4-4 4M9 12h9"/></svg>
                <span>Log out</span>
            </button>
        </form>
    </div>
</nav>
