@php
    $portalRole = strtolower($audience);
    $routePrefix = $portalRole.'.';
    $showNotificationPopup = in_array($audience, ['Admin', 'Member'], true);
    $portalBreadcrumb = match (true) {
        request()->routeIs($routePrefix.'dashboard') => ['label' => 'Workspace', 'current' => 'Dashboard'],
        request()->routeIs($routePrefix.'settings.*') => ['label' => 'Settings'],
        request()->routeIs('profile.edit') => ['label' => 'Profile', 'url' => route('profile.show')],
        request()->routeIs('profile.show') => ['label' => 'Account'],
        default => ['label' => 'Workspace'],
    };

    if (request()->routeIs($routePrefix.'*') && ! request()->routeIs($routePrefix.'*.index')) {
        $section = Str::before(Str::after(request()->route()->getName(), $routePrefix), '.');
        $indexRoute = $routePrefix.$section.'.index';
        if (Route::has($indexRoute)) {
            $portalBreadcrumb = ['label' => Str::ucfirst(str_replace('-', ' ', $section)), 'url' => route($indexRoute)];
        }
    }
    $contextLabel = trim($__env->yieldContent('breadcrumb-parent-label'));
    $contextUrl = trim($__env->yieldContent('breadcrumb-parent-url'));
@endphp
<header class="app-header portal-header" aria-label="Portal header">
    <button class="mobile-sidebar-toggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="{{ $mobileNavigationId }}">
        <span class="hamburger-icon" aria-hidden="true"><span></span><span></span><span></span></span>
    </button>
    <nav class="portal-breadcrumb" aria-label="Breadcrumb">
        @isset($portalBreadcrumb['url'])
            <a href="{{ $portalBreadcrumb['url'] }}">{{ $portalBreadcrumb['label'] }}</a>
        @else
            <span>{{ $portalBreadcrumb['label'] }}</span>
        @endisset
        <span aria-hidden="true">/</span>
        @if ($contextLabel !== '' && $contextUrl !== '')
            <a class="portal-breadcrumb-context" href="{{ $contextUrl }}" title="{{ $contextLabel }}">{{ $contextLabel }}</a>
            <span aria-hidden="true">/</span>
        @endif
        <span aria-current="page">{{ $portalBreadcrumb['current'] ?? trim($__env->yieldContent('title', 'Operations')) }}</span>
    </nav>
    <div class="header-actions">
        <button class="topbar-icon-button theme-toggle" type="button" data-theme-toggle aria-pressed="false" aria-label="Light mode" title="Switch to light mode" hidden>
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M19 5l-1.5 1.5m-11 11L5 19"/></svg>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 14.2A9.2 9.2 0 0 1 9.8 3a9.2 9.2 0 1 0 11.2 11.2Z"/></svg>
        </button>
        @if ($showNotificationPopup)
            <details class="portal-notification-menu" name="{{ $portalRole }}-header-menu" data-notification-menu>
                <summary class="topbar-icon-button" aria-label="Notifications" aria-controls="{{ $portalRole }}-notification-panel">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"></path></svg>
                </summary>
                <section class="portal-notification-panel" id="{{ $portalRole }}-notification-panel" aria-labelledby="{{ $portalRole }}-notification-heading">
                    <h2 id="{{ $portalRole }}-notification-heading">Notifications</h2>
                    <div class="portal-notification-content" data-notification-preview="{{ route($routePrefix.'notifications.preview') }}" aria-live="polite"></div>
                    <div class="portal-notification-footer">
                        <a class="portal-notification-inbox" href="{{ route($routePrefix.'notifications.index') }}" aria-label="View all notifications">View all</a>
                    </div>
                </section>
            </details>
        @else
            <a class="topbar-icon-button" href="{{ route($routePrefix.'notifications.index') }}" aria-label="Notifications" title="Notifications">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"></path></svg>
            </a>
        @endif
        <details class="user-menu"@if ($showNotificationPopup) name="{{ $portalRole }}-header-menu"@endif>
            <summary class="user-menu-trigger" aria-label="Account menu">
                <span class="user-menu-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->first_name ?: $audience, 0, 2)) }}</span>
                <span class="user-menu-identity"><strong>{{ auth()->user()->first_name ?: $audience }}</strong><span>{{ $audience }}</span></span>
            </summary>
            <div class="user-menu-panel">
                <a href="{{ route('profile.show') }}">View Profile</a>
                <a href="{{ route('profile.edit') }}">Edit Profile</a>
                <form method="post" action="{{ route('logout') }}" data-confirm="true" data-confirm-title="Log out?" data-confirm-message="You will be signed out of SmartGym Operations." data-confirm-label="Log out">
                    @csrf
                    <button class="logout-action" type="submit">Log Out</button>
                </form>
            </div>
        </details>
    </div>
</header>
