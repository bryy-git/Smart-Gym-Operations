@extends('layouts.staff')

@section('title', 'Staff Dashboard')

@section('content')
    @php
        $kpis = [
            ['label' => 'Check-ins today', 'value' => $attendance['checkInsToday'], 'description' => 'Recorded today', 'route' => route('staff.attendance.index'), 'icon' => 'checkin'],
            ['label' => 'Currently in gym', 'value' => $attendance['currentlyInGym'], 'description' => 'Open attendance sessions', 'route' => route('staff.attendance.index'), 'icon' => 'occupancy'],
            ['label' => 'Active members', 'value' => $activeMembers, 'description' => 'Active member profiles', 'route' => route('staff.members.index'), 'icon' => 'active'],
            ['label' => 'Inactive members', 'value' => $inactiveMembers, 'description' => 'Inactive member profiles', 'route' => route('staff.members.index'), 'icon' => 'members'],
            ['label' => 'Pending membership requests', 'value' => $pendingRequestCount, 'description' => 'Awaiting review', 'route' => route('staff.membership-requests.index'), 'icon' => 'membership'],
            ['label' => 'Equipment alerts', 'value' => $equipmentAlertCount, 'description' => 'Equipment requiring attention', 'route' => route('staff.equipment.index'), 'icon' => 'equipment'],
        ];
    @endphp

    <header class="page-heading admin-page-heading">
        <div>
            <p class="admin-dashboard-eyebrow">{{ $attendance['asOf']->format('l, F j, Y') }}</p>
            <h1>Good day, {{ auth()->user()->first_name ?: 'Staff' }}.</h1>
            <p>Here’s what needs attention today.</p>
        </div>
    </header>

    @include('dashboards.partials.operations-kpis')

    <div class="admin-section admin-operations-grid">
    <section class="admin-surface staff-dashboard-panel">
        <h2>Gym closure announcements</h2>
        @if ($relevantClosures->isEmpty())
            <p class="muted">There are no upcoming or active closure announcements.</p>
        @else
            <ul>
                @foreach ($relevantClosures as $closure)
                    <li>
                        <strong>{{ $closure->title }}</strong>
                        &#8212; {{ $closure->start_datetime->format('M j, Y g:i A') }} to {{ $closure->end_datetime->format('M j, Y g:i A') }}
                        @if ($closure->reason)
                            &#8212; {{ $closure->reason }}
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
        <p><a href="{{ route('staff.operating-schedules.index') }}">View weekly hours and all relevant closures</a></p>
    </section>

    <section class="admin-surface staff-dashboard-panel">
        <h2>Today's attendance</h2>
        @if ($recentAttendance->isEmpty())
            <p class="muted">No check-ins recorded today.</p>
        @else
            <ul>
                @foreach ($recentAttendance as $attendanceRecord)
                    <li>
                        {{ $attendanceRecord->member?->first_name }} {{ $attendanceRecord->member?->last_name }}
                        &#8212; {{ $attendanceRecord->check_in_at->format('g:i A') }}
                        @if ($attendanceRecord->check_out_at === null)
                            (currently in gym)
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
    </div>

    <section class="admin-section admin-surface staff-dashboard-panel">
        <h2>Membership requests requiring attention</h2>
        @if ($pendingRequests->isEmpty())
            <p class="muted">There are no pending membership requests.</p>
        @else
            <div class="table-scroll">
                <table>
                    <thead>
                    <tr><th>Member</th><th>Request</th><th>Submitted</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($pendingRequests as $request)
                        <tr>
                            <td>{{ $request->member?->first_name }} {{ $request->member?->last_name }}</td>
                            <td>{{ $request->request_type }}</td>
                            <td>{{ $request->requested_at->format('M j, Y g:i A') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="admin-section admin-operations-grid">
    <section class="admin-surface staff-dashboard-panel">
        <h2>Equipment alerts</h2>
        @if ($equipmentAlerts->isEmpty())
            <p class="muted">No equipment currently requires attention.</p>
        @else
            <ul>
                @foreach ($equipmentAlerts as $equipment)
                    <li>
                        <strong>{{ $equipment->equipment_name }}</strong> &#8212; {{ $equipment->equipment_status }}
                        @if ($equipment->usage_threshold !== null && $equipment->usage_since_maintenance >= $equipment->usage_threshold)
                            (usage {{ $equipment->usage_since_maintenance }} / threshold {{ $equipment->usage_threshold }})
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="admin-surface staff-dashboard-panel">
        <h2>Recently added members</h2>
        @if ($recentMembers->isEmpty())
            <p class="muted">No member profiles are available.</p>
        @else
            <ul>
                @foreach ($recentMembers as $member)
                    <li>{{ $member->first_name }} {{ $member->last_name }} &#8212; {{ $member->member_status }}</li>
                @endforeach
            </ul>
        @endif
    </section>
    </div>
@endsection


