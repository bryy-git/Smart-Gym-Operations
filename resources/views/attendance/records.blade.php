<div id="attendance-records" data-session-count="{{ number_format($attendances->total()) }} {{ Str::plural('session', $attendances->total()) }}{{ $hasFilters ? ' found' : '' }}">
    @if ($attendances->isEmpty())
        <div class="record-directory-empty">
            @if ($attendances->total() > 0)
                <p><strong>No sessions on this page.</strong></p>
                <a href="{{ $attendances->url(1) }}">Go to the first page</a>
            @elseif ($hasFilters)
                <p><strong>No attendance records match these filters.</strong></p>
                <p>Try a different member, date range, session, or source.</p>
            @else
                <p><strong>No attendance records yet.</strong></p>
            @endif
        </div>
    @else
        <table class="record-directory-table" role="table" aria-labelledby="attendance-sessions-heading">
            <thead role="rowgroup">
                <tr role="row">
                    <th scope="col" role="columnheader">Member</th>
                    <th scope="col" role="columnheader">Check-in</th>
                    <th scope="col" role="columnheader">Check-out</th>
                    <th scope="col" role="columnheader">Source</th>
                    <th scope="col" role="columnheader">Session</th>
                    <th scope="col" role="columnheader">Actions</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                @foreach ($attendances as $attendance)
                    @php
                        $member = $attendance->member;
                        $visitor = $member ?? $attendance->walkIn;
                        $name = trim($visitor->first_name.' '.$visitor->last_name);
                        $isOpen = $attendance->check_out_at === null;
                    @endphp
                    <tr role="row">
                        <th scope="row" role="rowheader" class="record-directory-identity">
                            @if ($member)<a href="{{ route($routePrefix.'members.show', $member) }}">{{ $name }}</a><span>{{ $member->user->email }}</span><small>Member</small>@else<strong>{{ $name }}</strong><span>{{ $attendance->walkIn->address }}</span><small>Walk-in</small>@endif
                        </th>
                        <td role="cell">
                            <span class="record-directory-mobile-label" aria-hidden="true">Check-in</span>
                            <time datetime="{{ $attendance->check_in_at->toIso8601String() }}">{{ $attendance->check_in_at->copy()->setTimezone(\App\Models\Attendance::DISPLAY_TIMEZONE)->format('M j, Y g:i A') }}</time>
                        </td>
                        <td role="cell">
                            <span class="record-directory-mobile-label" aria-hidden="true">Check-out</span>
                            @if ($isOpen)
                                <span class="attendance-directory-unset">N/A</span>
                            @else
                                <time datetime="{{ $attendance->check_out_at->toIso8601String() }}">{{ $attendance->check_out_at->copy()->setTimezone(\App\Models\Attendance::DISPLAY_TIMEZONE)->format('M j, Y g:i A') }}</time>
                            @endif
                        </td>
                        <td role="cell">
                            <span class="record-directory-mobile-label" aria-hidden="true">Source</span>
                            {{ $attendance->attendance_source }}
                        </td>
                        <td role="cell">
                            <span class="record-directory-mobile-label" aria-hidden="true">Session</span>
                            <span @class(['record-directory-status', 'record-directory-status-active' => $isOpen])>{{ $isOpen ? 'Open' : 'Closed' }}</span>
                        </td>
                        <td role="cell" class="record-directory-row-actions">
                            <div>
                                @if ($isOpen)
                                    <form class="js-loading-form" method="POST" action="{{ route($routePrefix.'attendance.check-out', $attendance) }}">
                                        @csrf
                                        <button type="submit" aria-label="Check out {{ $name }}" data-loading-label="Checking out..." data-turbo-submits-with="Checking out...">Check out</button>
                                    </form>
                                @endif
                                <a href="{{ route($routePrefix.'attendance.edit', $attendance) }}" aria-label="Correct attendance for {{ $name }}">Correct</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($attendances->hasPages())
            <div class="record-directory-pagination">{{ $attendances->links() }}</div>
        @endif
    @endif
</div>
