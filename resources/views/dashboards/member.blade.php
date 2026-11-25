@extends('layouts.account')

@section('title', 'Member Dashboard')

@section('content')
<div class="record-directory member-portal-dashboard">
    <header class="record-directory-heading">
        <div>
            <h1>Welcome back, {{ $member?->first_name ?: auth()->user()->first_name ?: 'Member' }}.</h1>
            <time datetime="{{ $today->toDateString() }}">{{ $today->format('l, F j, Y') }}</time>
        </div>
    </header>

    @if (! $member)
        <p class="record-directory-panel member-dashboard-card" role="status">No member profile is linked to this account yet. Contact gym staff for assistance.</p>
    @else
        <div class="member-dashboard-grid">
            <section class="record-directory-panel member-dashboard-card" aria-labelledby="member-dashboard-membership">
                <div class="record-directory-list-heading">
                    <h2 id="member-dashboard-membership">Membership</h2>
                    @if ($membership)
                        <span @class(['record-directory-status', 'record-directory-status-active' => $membership->display_status === 'Active'])>{{ $membership->display_status }}</span>
                    @endif
                </div>
                @if ($membership)
                    <p class="member-dashboard-plan">{{ $membership->plan_name_snapshot }}</p>
                    <dl class="member-dashboard-dates">
                        @if ($membership->display_status === 'Upcoming')
                            <div>
                                <dt>Starts on</dt>
                                <dd><time datetime="{{ $membership->start_date->toDateString() }}">{{ $membership->start_date->format('M j, Y') }}</time></dd>
                            </div>
                        @endif
                        <div>
                            <dt>{{ match ($membership->display_status) {
                                'Expired' => 'Expired on',
                                'Suspended' => 'Scheduled end',
                                default => 'Expires on',
                            } }}</dt>
                            <dd><time datetime="{{ $coverageEnd->toDateString() }}">{{ $coverageEnd->format('M j, Y') }}</time></dd>
                        </div>
                    </dl>
                    @if ($coverageEnd->gt($membership->end_date))
                        <p class="record-directory-meta">Includes scheduled renewals</p>
                    @endif
                @else
                    <p class="member-dashboard-plan">No membership yet</p>
                @endif
                <div class="record-directory-actions">
                    @if ($membership)
                        <a class="record-directory-button record-directory-primary" href="{{ route('member.memberships.index') }}">View membership</a>
                    @else
                        <a class="record-directory-button record-directory-primary" href="{{ route('member.plans.index') }}">Browse plans</a>
                    @endif
                </div>
            </section>

            <section class="record-directory-panel member-dashboard-card" aria-labelledby="member-dashboard-attendance">
                <div class="record-directory-list-heading"><h2 id="member-dashboard-attendance">Attendance status</h2></div>
                <p class="member-dashboard-plan">{{ $openAttendance ? 'Checked in' : 'Not checked in' }}</p>
                @if ($openAttendance)
                    <p class="record-directory-meta">Since <time datetime="{{ $openAttendance->check_in_at->toIso8601String() }}">{{ $openAttendance->check_in_at->format('M j, Y g:i A') }}</time></p>
                @endif
                <div class="record-directory-actions">
                    <a class="record-directory-button" href="{{ route('member.attendance.index') }}">Go to Attendance</a>
                </div>
            </section>
        </div>

        @if ($relevantClosures->isNotEmpty())
            <section class="record-directory-panel member-dashboard-card" aria-labelledby="member-dashboard-notices">
                <div class="record-directory-list-heading">
                    <h2 id="member-dashboard-notices">Gym notices</h2>
                    <a href="{{ route('member.operating-schedules.index') }}">View operating hours</a>
                </div>
                <ul class="member-dashboard-list">
                    @foreach ($relevantClosures as $closure)
                        <li>
                            <div class="record-directory-list-heading">
                                <strong>{{ $closure->title }}</strong>
                                <span class="record-directory-status">{{ $closure->display_status }}</span>
                            </div>
                            <p class="record-directory-meta">
                                <time datetime="{{ $closure->start_datetime->toIso8601String() }}">{{ $closure->start_datetime->format('M j, Y g:i A') }}</time>
                                to <time datetime="{{ $closure->end_datetime->toIso8601String() }}">{{ $closure->end_datetime->format('M j, Y g:i A') }}</time>
                            </p>
                            @if (filled($closure->reason))
                                <p>{{ $closure->reason }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="member-dashboard-grid">
            @include('dashboards.partials.member-attendance-calendar')
            <section class="record-directory-panel member-dashboard-card" aria-labelledby="member-dashboard-recent-visits">
                <div class="record-directory-list-heading">
                    <h2 id="member-dashboard-recent-visits">Recent visits</h2>
                    <a href="{{ route('member.attendance.index') }}">View attendance history</a>
                </div>
                <p class="record-directory-meta"><strong>{{ number_format($attendanceCount) }}</strong> {{ Str::plural('visit', $attendanceCount) }} in the last 30 days</p>
                <ul class="member-dashboard-list">
                    @forelse ($recentAttendance as $visit)
                        <li class="member-dashboard-visit">
                            <div>
                                <time class="member-dashboard-visit-date" datetime="{{ $visit->check_in_at->toIso8601String() }}">{{ $visit->check_in_at->format('M j, Y') }}</time>
                                <p class="record-directory-meta">Checked in at {{ $visit->check_in_at->format('g:i A') }}</p>
                            </div>
                            @if ($visit->check_out_at)
                                <p class="record-directory-meta">Checked out <time datetime="{{ $visit->check_out_at->toIso8601String() }}">{{ $visit->check_out_at->isSameDay($visit->check_in_at) ? $visit->check_out_at->format('g:i A') : $visit->check_out_at->format('M j, Y g:i A') }}</time></p>
                            @else
                                <span class="record-directory-status record-directory-status-active">Open</span>
                            @endif
                        </li>
                    @empty
                        <li class="record-directory-meta">No visits yet.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    @endif
</div>
@endsection
