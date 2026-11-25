@extends('layouts.admin')

@section('title', 'Admin Dashboard')

@section('content')
    @php
        $hour = $attendance['asOf']->copy()->setTimezone('Asia/Manila')->hour;
        $greeting = match (true) {
            $hour < 12 => 'Good morning',
            $hour < 18 => 'Good afternoon',
            default => 'Good evening',
        };
        $firstName = trim(auth()->user()->first_name ?? '');

        $kpis = [
            ['label' => 'Currently in gym', 'value' => $attendance['currentlyInGym'], 'route' => route('admin.attendance.index'), 'icon' => 'occupancy'],
            ['label' => 'Check-ins today', 'value' => $attendance['checkInsToday'], 'route' => route('admin.attendance.index'), 'icon' => 'checkin'],
            ['label' => 'Active memberships', 'value' => $activeMemberships, 'route' => route('admin.memberships.index', ['status' => 'Active']), 'icon' => 'membership'],
            ['label' => 'Total members', 'value' => $totalMembers, 'route' => route('admin.members.index'), 'icon' => 'members'],
        ];
        $alerts = collect([
            ['label' => 'Pending refunds', 'count' => $pendingRefundCount, 'url' => route('admin.refunds.index', ['status' => 'Pending'])],
            ['label' => 'Pending membership requests', 'count' => $pendingRequestCount, 'url' => route('admin.membership-requests.index', ['status' => 'Pending'])],
            ['label' => 'Equipment alerts', 'count' => $equipmentAlertCount, 'url' => route('admin.equipment.index', ['alerts' => 1])],
            ['label' => 'Expiring memberships', 'detail' => 'Within 7 days', 'count' => $expiringMembershipCount, 'url' => route('admin.memberships.index', ['status' => 'Expiring'])],
        ])->filter(fn ($alert) => $alert['count'] > 0);
    @endphp

    <div class="admin-overview">
        <header class="admin-overview-heading">
            <div>
                <h1>{{ $greeting }}{{ $firstName === '' ? '' : ', '.$firstName }}!</h1>
                <time datetime="{{ $attendance['asOf']->toDateString() }}">{{ $attendance['asOf']->format('l, F j, Y') }}</time>
            </div>
            <div class="admin-overview-actions">
                <a class="admin-overview-button admin-overview-button--primary" href="{{ route('admin.payments.create') }}">Record payment</a>
                <a class="admin-overview-button" href="{{ route('admin.members.create') }}">Add member</a>
            </div>
        </header>

        <div class="admin-overview-summary">
            <section class="admin-overview-card admin-overview-operations" aria-labelledby="admin-today-title">
                <h2 id="admin-today-title">Today at the gym</h2>
                @include('dashboards.partials.operations-kpis')
            </section>

            <section class="admin-overview-card admin-overview-revenue" aria-labelledby="admin-revenue-title">
                <div class="admin-overview-card-heading">
                    <h2 id="admin-revenue-title">Revenue this month</h2>
                    <span>{{ $attendance['asOf']->format('F Y') }}</span>
                </div>
                <dl class="admin-overview-amounts">
                    <div class="admin-overview-net">
                        <dt>Net revenue</dt>
                        <dd>{{ $netRevenue < 0 ? '-' : '' }}₱{{ number_format(abs($netRevenue), 2) }}</dd>
                    </div>
                    <div>
                        <dt>Payments received</dt>
                        <dd>₱{{ number_format((float) $grossRevenue, 2) }}</dd>
                    </div>
                    <div>
                        <dt>Approved refunds</dt>
                        <dd>₱{{ number_format((float) $approvedRefunds, 2) }}</dd>
                    </div>
                </dl>
                <div class="admin-overview-links">
                    <a href="{{ route('admin.payments.index') }}">View payments <span aria-hidden="true">&rarr;</span></a>
                    <a href="{{ route('admin.refunds.index') }}">View refunds <span aria-hidden="true">&rarr;</span></a>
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

        <section class="admin-overview-card admin-overview-activity" aria-labelledby="admin-activities-title">
            <div class="admin-activities-panel">
                <div class="admin-section-heading">
                    <div>
                        <h2 id="admin-activities-title">Recent activity</h2>
                    </div>
                </div>
                @if ($activities->isEmpty())
                    <p class="admin-empty-state">No activities have been recorded yet.</p>
                @else
                    <ol class="admin-activity-list">
                        @foreach ($activities as $activity)
                            <li>
                                <span class="admin-activity-marker" aria-hidden="true"></span>
                                <div class="admin-activity-content">
                                    <p>{{ $activity->description ?: $activity->action }}</p>
                                    <span>
                                        {{ $activity->user
                                            ? trim($activity->user->first_name.' '.$activity->user->last_name)
                                            : 'System' }}
                                        &middot; {{ $activity->affected_entity }}
                                        @if ($activity->affected_record_id)
                                            #{{ $activity->affected_record_id }}
                                        @endif
                                    </span>
                                </div>
                                <time datetime="{{ $activity->created_at->toIso8601String() }}" title="{{ $activity->created_at->format('M j, Y, g:i A') }}">
                                    {{ $activity->created_at->diffForHumans() }}
                                </time>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </section>
    </div>
@endsection
