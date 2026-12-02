<section class="staff-activity" aria-labelledby="staff-activity-title">
    <h2 id="staff-activity-title">Recent activity</h2>

    <div class="staff-activity-grid">
        <section class="admin-overview-card staff-activity-panel">
            <header class="staff-activity-heading">
                <h3>Closure announcements</h3>
                <a href="{{ route('staff.operating-schedules.index') }}">View schedule <span aria-hidden="true">&rarr;</span></a>
            </header>

            @if ($relevantClosures->isEmpty())
                <p class="staff-activity-detail">No current or upcoming closures.</p>
            @else
                <ul class="staff-activity-list" role="list">
                    @foreach ($relevantClosures as $closure)
                        <li class="staff-activity-row">
                            <div>
                                <strong>{{ $closure->title }}</strong>
                                <span class="staff-activity-detail">
                                    <time datetime="{{ $closure->start_datetime->toIso8601String() }}">{{ $closure->start_datetime->format('M j, Y g:i A') }}</time>
                                    to
                                    <time datetime="{{ $closure->end_datetime->toIso8601String() }}">{{ $closure->end_datetime->format('M j, Y g:i A') }}</time>
                                </span>
                                @if ($closure->reason)
                                    <span class="staff-activity-detail">{{ $closure->reason }}</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="admin-overview-card staff-activity-panel">
            <header class="staff-activity-heading">
                <h3>Membership requests</h3>
                <a href="{{ route('staff.membership-requests.index', ['status' => 'Pending']) }}">View requests <span aria-hidden="true">&rarr;</span></a>
            </header>

            @if ($pendingRequests->isEmpty())
                <p class="staff-activity-detail">No pending membership requests.</p>
            @else
                <ul class="staff-activity-list" role="list">
                    @foreach ($pendingRequests as $request)
                        <li class="staff-activity-row">
                            <div>
                                <strong>{{ $request->member?->first_name }} {{ $request->member?->last_name }}</strong>
                                <span class="staff-activity-detail">{{ $request->request_type }}</span>
                            </div>
                            <time class="staff-activity-meta" datetime="{{ $request->requested_at->toIso8601String() }}">
                                {{ $request->requested_at->format('M j, Y') }}
                                <span class="staff-activity-detail">{{ $request->requested_at->format('g:i A') }}</span>
                            </time>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="admin-overview-card staff-activity-panel">
            <header class="staff-activity-heading">
                <h3>Today's attendance</h3>
                <a href="{{ route('staff.attendance.index') }}">View attendance <span aria-hidden="true">&rarr;</span></a>
            </header>

            @if ($recentAttendance->isEmpty())
                <p class="staff-activity-detail">No check-ins recorded today.</p>
            @else
                <ul class="staff-activity-list" role="list">
                    @foreach ($recentAttendance as $attendanceRecord)
                        <li class="staff-activity-row">
                            <div>
                                <strong>{{ $attendanceRecord->member?->first_name }} {{ $attendanceRecord->member?->last_name }}</strong>
                                @if ($attendanceRecord->check_out_at === null)
                                    <span class="staff-activity-detail">Currently in gym</span>
                                @endif
                            </div>
                            <time class="staff-activity-meta" datetime="{{ $attendanceRecord->check_in_at->toIso8601String() }}">{{ $attendanceRecord->check_in_at->format('g:i A') }}</time>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="admin-overview-card staff-activity-panel">
            <header class="staff-activity-heading">
                <h3>Recently added members</h3>
                <a href="{{ route('staff.members.index') }}">View members <span aria-hidden="true">&rarr;</span></a>
            </header>

            @if ($recentMembers->isEmpty())
                <p class="staff-activity-detail">No member profiles are available.</p>
            @else
                <ul class="staff-activity-list" role="list">
                    @foreach ($recentMembers as $member)
                        <li class="staff-activity-row">
                            <strong>{{ $member->first_name }} {{ $member->last_name }}</strong>
                            <span class="staff-activity-status">{{ $member->member_status }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</section>
