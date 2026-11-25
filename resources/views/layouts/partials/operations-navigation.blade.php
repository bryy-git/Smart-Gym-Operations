<nav aria-label="{{ $audience }} navigation">
    @include('layouts.partials.sidebar-brand', ['dashboardRoute' => strtolower($audience).'.dashboard'])
    <a href="{{ route(strtolower($audience).'.dashboard') }}" @if (request()->routeIs(strtolower($audience).'.dashboard')) aria-current="page" @endif><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 11 9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg><span>Dashboard</span></a>

    <details class="sidebar-group" data-sidebar-group @if (request()->routeIs(strtolower($audience).'.members.*', strtolower($audience).'.membership-plans.*', strtolower($audience).'.memberships.*', strtolower($audience).'.membership-requests.*')) open @endif>
        <summary><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3.5 20c.5-3.4 2.3-5 5.5-5s5 1.6 5.5 5M16 5.5a3 3 0 0 1 0 5.8M16 15c2.5.4 4 2 4.5 5"/></svg><span>People & memberships</span></summary>
        <div class="sidebar-group-links">
            <a href="{{ route(strtolower($audience).'.members.index') }}" @if (request()->routeIs(strtolower($audience).'.members.*')) aria-current="page" @endif><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3"/><path d="M5 20c.6-3.5 2.9-5 7-5s6.4 1.5 7 5"/></svg><span>Members</span></a>
            <a href="{{ route(strtolower($audience).'.membership-plans.index') }}" @if (request()->routeIs(strtolower($audience).'.membership-plans.*')) aria-current="page" @endif><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 9h10M7 13h6"/></svg><span>Membership plans</span></a>
            <a href="{{ route(strtolower($audience).'.memberships.index') }}" @if (request()->routeIs(strtolower($audience).'.memberships.*')) aria-current="page" @endif><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16v12H4zM8 7V5h8v2M8 12h8"/></svg><span>Memberships</span></a>
            <a href="{{ route(strtolower($audience).'.membership-requests.index') }}" @if (request()->routeIs(strtolower($audience).'.membership-requests.*')) aria-current="page" @endif><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l3 3v15H6zM9 12h6M9 16h4"/></svg><span>Requests</span></a>
        </div>
    </details>

    <details class="sidebar-group" data-sidebar-group @if (request()->routeIs(strtolower($audience).'.attendance.*', strtolower($audience).'.equipment.*', strtolower($audience).'.operating-schedules.*') || ($audience === 'Admin' && request()->routeIs('admin.gym-closures.*'))) open @endif>
        <summary><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3 4 13l7 1 1 7 10-10-7-1z"/></svg><span>Gym operations</span></summary>
        <div class="sidebar-group-links">
            <a href="{{ route(strtolower($audience).'.attendance.index') }}" @if (request()->routeIs(strtolower($audience).'.attendance.*')) aria-current="page" @endif><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M8 9h8M8 13l2 2 4-4"/></svg><span>Attendance</span></a>
            <a href="{{ route(strtolower($audience).'.equipment.index') }}" @if (request()->routeIs(strtolower($audience).'.equipment.*')) aria-current="page" @endif><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5 5 5M4 20l6-6M13 4l7 7-3 3-7-7zM3 21h6"/></svg><span>Equipment</span></a>
            <a href="{{ route(strtolower($audience).'.operating-schedules.index') }}" @if (request()->routeIs(strtolower($audience).'.operating-schedules.*')) aria-current="page" @endif><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path d="M12 7v5l3 2"/></svg><span>Operating schedule</span></a>
        @if ($audience === 'Admin')
            <a href="{{ route('admin.gym-closures.index') }}" @if (request()->routeIs('admin.gym-closures.*')) aria-current="page" @endif><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5zM8 8h8M8 12h5"/></svg><span>Gym closures</span></a>
        @endif
        </div>
    </details>

    <details class="sidebar-group" data-sidebar-group @if (request()->routeIs(strtolower($audience).'.payments.*', strtolower($audience).'.refunds.*', strtolower($audience).'.notifications.*')) open @endif>
        <summary><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16v13H4zM7 7V5h10v2M4 11h16"/></svg><span>Finance & updates</span></summary>
        <div class="sidebar-group-links">
            <a href="{{ route(strtolower($audience).'.payments.index') }}" @if (request()->routeIs(strtolower($audience).'.payments.*')) aria-current="page" @endif><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/></svg><span>Payments</span></a>
            <a href="{{ route(strtolower($audience).'.refunds.index') }}" @if (request()->routeIs(strtolower($audience).'.refunds.*')) aria-current="page" @endif><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11a8 8 0 1 0 1 4"/><path d="M20 5v6h-6"/><path d="M8 12h8"/></svg><span>Refunds</span></a>
            <a href="{{ route(strtolower($audience).'.notifications.index') }}" @if (request()->routeIs(strtolower($audience).'.notifications.*')) aria-current="page" @endif><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><span>Notifications</span></a>
        </div>
    </details>

    <div class="sidebar-bottom-actions">
        @if ($audience === 'Admin')
        <a href="{{ route('admin.activity-logs.index') }}" aria-label="Activity logs" @if (request()->routeIs('admin.activity-logs.*')) aria-current="page" @endif><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5zM8 8h8M8 12h5M8 16h8"/></svg><span>Activity logs</span></a>
        <a href="{{ route('admin.settings.gym-information.edit') }}" aria-label="Settings" @if (request()->routeIs('admin.settings.*')) aria-current="page" @endif><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1"/><circle cx="12" cy="12" r="4"/></svg><span>Settings</span></a>
        @endif
        <form method="post" action="{{ route('logout') }}" class="sidebar-logout-form" data-confirm="true" data-confirm-title="Log out?" data-confirm-message="You will be signed out of SmartGym Operations." data-confirm-label="Log out">@csrf<button type="submit" aria-label="Log out"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5v16h5M14 8l4 4-4 4M9 12h9"/></svg><span>Log out</span></button></form>
    </div>
</nav>

