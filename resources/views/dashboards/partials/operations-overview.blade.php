@php
    $hour = $attendance['asOf']->copy()->setTimezone('Asia/Manila')->hour;
    $greeting = match (true) {
        $hour < 12 => 'Good morning',
        $hour < 18 => 'Good afternoon',
        default => 'Good evening',
    };
    $firstName = trim(auth()->user()->first_name ?? '');

    $kpis = [
        ['label' => 'Currently in gym', 'value' => $attendance['currentlyInGym'], 'route' => route($routePrefix.'.attendance.index'), 'icon' => 'occupancy'],
        ['label' => 'Check-ins today', 'value' => $attendance['checkInsToday'], 'route' => route($routePrefix.'.attendance.index'), 'icon' => 'checkin'],
        ['label' => 'Active memberships', 'value' => $activeMemberships, 'route' => route($routePrefix.'.memberships.index', ['status' => 'Active']), 'icon' => 'membership'],
        ['label' => 'Total members', 'value' => $totalMembers, 'route' => route($routePrefix.'.members.index'), 'icon' => 'members'],
    ];
    $alerts = [
        ['label' => 'Pending membership requests', 'count' => $pendingRequestCount, 'url' => route($routePrefix.'.membership-requests.index', ['status' => 'Pending'])],
        ['label' => 'Expiring memberships', 'detail' => 'Within 7 days', 'count' => $expiringMembershipCount, 'url' => route($routePrefix.'.memberships.index', ['status' => 'Expiring'])],
    ];
    if ($routePrefix === 'admin') {
        array_unshift($alerts, ['label' => 'Pending refunds', 'count' => $pendingRefundCount, 'url' => route('admin.refunds.index', ['status' => 'Pending'])]);
    }
    $alerts = collect($alerts)->filter(fn ($alert) => $alert['count'] > 0);
@endphp

<div class="admin-overview">
    <header class="admin-overview-heading">
        <div>
            <h1>{{ $greeting }}{{ $firstName === '' ? '' : ', '.$firstName }}!</h1>
            <time datetime="{{ $attendance['asOf']->toDateString() }}">{{ $attendance['asOf']->format('l, F j, Y') }}</time>
        </div>
        <div class="admin-overview-actions">
            <a class="admin-overview-button admin-overview-button--primary" href="{{ route($routePrefix.'.payments.create') }}">Record payment</a>
            <a class="admin-overview-button" href="{{ route($routePrefix.'.members.create') }}">Add member</a>
        </div>
    </header>

    <div class="admin-overview-summary">
        <section class="admin-overview-card admin-overview-operations" aria-labelledby="admin-today-title">
            <h2 id="admin-today-title">Today at the gym</h2>
            @include('dashboards.partials.operations-kpis')
        </section>

        <section class="admin-overview-card admin-overview-revenue" aria-labelledby="admin-revenue-title">
            <div class="admin-overview-card-heading">
                <h2 id="admin-revenue-title">{{ $routePrefix === 'admin' ? 'Revenue this month' : 'Payments this month' }}</h2>
                <span>{{ $attendance['asOf']->format('F Y') }}</span>
            </div>
            <dl class="admin-overview-amounts">
                @if ($routePrefix === 'admin')
                    <div class="admin-overview-net">
                        <dt>Net revenue</dt>
                        <dd>{{ $netRevenue < 0 ? '-' : '' }}₱{{ number_format(abs($netRevenue), 2) }}</dd>
                    </div>
                @endif
                <div @class(['admin-overview-net' => $routePrefix === 'staff'])>
                    <dt>Payments received</dt>
                    <dd>₱{{ number_format((float) $grossRevenue, 2) }}</dd>
                </div>
                @if ($routePrefix === 'admin')
                    <div>
                        <dt>Approved refunds</dt>
                        <dd>₱{{ number_format((float) $approvedRefunds, 2) }}</dd>
                    </div>
                @endif
            </dl>
            <div class="admin-overview-links">
                <a href="{{ route($routePrefix.'.payments.index') }}">View payments <span aria-hidden="true">&rarr;</span></a>
                @if ($routePrefix === 'admin')
                    <a href="{{ route($routePrefix.'.refunds.index') }}">View refunds <span aria-hidden="true">&rarr;</span></a>
                @endif
            </div>
        </section>
    </div>

    <section class="admin-overview-card admin-overview-attention" aria-labelledby="admin-attention-title">
        <h2 id="admin-attention-title">Needs attention</h2>
        @if ($alerts->isEmpty())
            <p>No items need attention.</p>
        @else
            <ul>
                @foreach ($alerts as $alert)
                    <li>
                        <a href="{{ $alert['url'] }}">
                            <span class="admin-overview-alert-label">
                                <strong>{{ $alert['label'] }}</strong>
                                @isset($alert['detail'])
                                    <small>{{ $alert['detail'] }}</small>
                                @endisset
                            </span>
                            <span class="admin-overview-alert-count">{{ number_format($alert['count']) }}</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @include('dashboards.partials.admin-trends')

    @include('dashboards.partials.'.$routePrefix.'-recent-activity')
</div>
