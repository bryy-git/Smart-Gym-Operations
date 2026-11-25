<!DOCTYPE html>
<html lang="en" class="operations-document">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#121212">
    <title>@yield('title', 'Operations') | SmartGym {{ $audience }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="operations-area{{ request()->routeIs(strtolower($audience).'.dashboard') ? ' operations-dashboard' : '' }}{{ request()->routeIs('profile.*') ? ' profile-page' : '' }}">
@include('layouts.partials.portal-header', ['audience' => $audience, 'mobileNavigationId' => 'mobile-navigation'])
<div class="mobile-sidebar" id="mobile-navigation" hidden>
    @include('layouts.partials.operations-navigation', ['audience' => $audience])
</div>
<div class="app-shell">
    <aside class="sidebar brand-sidebar" aria-label="Primary navigation">
        @include('layouts.partials.operations-navigation', ['audience' => $audience])
    </aside>
    <div class="main-column">
<main class="main-content">
    @if (session('status'))
        <div class="status-message" role="status">{{ session('status') }}</div>
    @endif
    @if (session('success'))
        <div class="success-message" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="error" role="alert"><strong>Error:</strong> {{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="error validation-summary" id="validation-summary" role="alert" aria-labelledby="validation-summary-heading" tabindex="-1">
            <strong id="validation-summary-heading">Please correct the following:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @yield('content')
</main>
    </div>
</div>
</body>
</html>


