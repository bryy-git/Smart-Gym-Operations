<!DOCTYPE html>
@php($showMemberNavigation = auth()->user()?->role === 'Member' && request()->routeIs('member.*', 'profile.*'))
@php($showApplicationForm = request()->routeIs('applications.*'))
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="{{ request()->routeIs('login', 'password.*') || $showApplicationForm ? '#121212' : '#EEEEEE' }}">
    <title>@yield('title', 'Account') | SmartGym Operations</title>
    @include('layouts.partials.app-assets')
</head>
<body @class(['auth-page' => request()->routeIs('login', 'password.*') || $showApplicationForm, 'application-page' => $showApplicationForm, 'member-area' => $showMemberNavigation, 'profile-page' => request()->routeIs('profile.*')])>
@if ($showMemberNavigation)
    @include('layouts.partials.portal-header', ['audience' => 'Member', 'mobileNavigationId' => 'member-mobile-navigation'])
@elseif (! request()->routeIs('login'))
<header class="app-header">
    <a class="brand" href="{{ auth()->check() ? route(strtolower(auth()->user()->role).'.dashboard') : route('home') }}">
        <img class="brand-logo" src="{{ asset('images/logo.png') }}" alt="SmartGym logo">
        SmartGym <span class="muted">Operations</span>
    </a>
    <div class="header-actions">
        @auth
            <a class="topbar-icon-button" href="{{ route('member.notifications.index') }}" aria-label="Notifications" title="Notifications"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"></path></svg></a>
            <details class="user-menu" @if (auth()->user()->role === 'Member') open @endif>
                <summary class="user-menu-trigger">
                    <span class="user-menu-avatar" aria-hidden="true">
                        <svg viewBox="0 0 24 24" role="presentation">
                            <circle cx="12" cy="8" r="3.25"></circle>
                            <path d="M5.5 20c.55-3.25 2.72-5 6.5-5s5.95 1.75 6.5 5"></path>
                        </svg>
                    </span>
                    <span class="user-menu-identity">
                        <strong>{{ auth()->user()->first_name ?: auth()->user()->role }}</strong>
                        <span>{{ auth()->user()->role }}</span>
                    </span>
                </summary>
                <div class="user-menu-panel">
                    <a href="{{ route('profile.show') }}">View profile</a>
                    <a href="{{ route('profile.edit') }}">Edit profile</a>
                    <form method="post" action="{{ route('logout') }}" data-confirm="true" data-confirm-title="Log out?" data-confirm-message="You will be signed out of SmartGym Operations." data-confirm-label="Log out">
                        @csrf
                        <button class="logout-action" type="submit">Log out</button>
                    </form>
                </div>
            </details>
        @else
            <a href="{{ route('home') }}">Home</a>
            @if (! request()->routeIs('login'))
                <a class="button secondary" href="{{ route('login') }}">Log in</a>
            @endif
        @endauth
    </div>
</header>
@endif

@if ($showMemberNavigation)
    <div class="mobile-sidebar" id="member-mobile-navigation" hidden>
        @include('layouts.partials.member-navigation')
    </div>
    <div class="app-shell member-app-shell">
        <aside class="sidebar brand-sidebar" aria-label="Primary navigation">
            @include('layouts.partials.member-navigation')
        </aside>
        <div class="main-column">
@endif
<main class="{{ request()->routeIs('login', 'password.*', 'applications.*') ? 'auth-shell' : ($showMemberNavigation ? 'main-content member-shell' : 'member-shell') }}{{ request()->routeIs('login', 'password.*') ? ' auth-login-shell' : '' }}">
    <div class="{{ request()->routeIs('login', 'password.*', 'applications.*') ? 'auth-card' : '' }}{{ request()->routeIs('login', 'password.*') ? ' auth-login-card' : '' }}">
        @if (session('status'))
            <div class="status-message" role="status">{{ session('status') }}</div>
        @endif
        @if (session('success'))
            <div class="success-message" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            @php($pendingApprovalMessage = 'Your member application is still pending approval. You can sign in after gym staff approve it.')
            @if (request()->routeIs('login') && $errors->first('email') === $pendingApprovalMessage)
                <dialog class="pending-approval-dialog" id="pending-approval-dialog" aria-labelledby="pending-approval-title" aria-describedby="pending-approval-message">
                    <div class="pending-approval-dialog__icon" aria-hidden="true">✓</div>
                    <h2 id="pending-approval-title">Application pending</h2>
                    <p id="pending-approval-message">{{ $pendingApprovalMessage }}</p>
                    <button type="button" class="button" data-pending-approval-close>Got it</button>
                </dialog>
            @else
                <div class="error validation-summary" id="validation-summary" role="alert" tabindex="-1">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif
        @endif
        @yield('content')
    </div>
</main>
@if ($showMemberNavigation)
        </div>
    </div>
@endif
</body>
</html>


