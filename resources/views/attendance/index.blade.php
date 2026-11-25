@extends($routePrefix === 'staff.' ? 'layouts.staff' : 'layouts.admin')

@section('title', 'Attendance')

@section('content')
@php
    $hasFilters = count(array_filter($filters)) > 0;
    $capacity = $occupancy['maximum_capacity'];
@endphp
<div class="record-directory attendance-directory">
    <header class="record-directory-heading">
        <div>
            <h1>Attendance</h1>
            <p>Monitor gym occupancy and manage check-in and check-out records.</p>
        </div>
        <a class="record-directory-button record-directory-primary" href="{{ route($routePrefix.'attendance.check-in.create') }}">Staff-assisted check-in</a>
    </header>

    <section class="record-directory-panel attendance-occupancy" aria-labelledby="occupancy-heading">
        <div class="attendance-occupancy-summary">
            <h2 id="occupancy-heading">Current occupancy</h2>
            <p id="occupancy-value" class="attendance-occupancy-value" data-occupancy-endpoint="{{ route($routePrefix.'attendance.occupancy') }}">
                {{ number_format($occupancy['occupancy']) }}@if ($capacity !== null) / {{ number_format($capacity) }}@endif
            </p>
            <p id="occupancy-description" class="attendance-occupancy-description">{{ $capacity === null ? 'People in the gym. No capacity limit configured.' : 'People in the gym / maximum capacity' }}</p>
            <progress id="occupancy-meter" aria-label="Gym capacity used" max="{{ $capacity ?? 1 }}" value="{{ min($occupancy['occupancy'], $capacity ?? 1) }}" @if ($capacity === null) hidden @endif></progress>
            <p id="occupancy-warning" class="attendance-occupancy-notice" role="status" @if (! $occupancy['at_capacity']) hidden @endif>
                {{ $capacity !== null && $occupancy['occupancy'] > $capacity ? 'Over capacity. Valid check-ins are still allowed.' : 'At capacity. Valid check-ins are still allowed.' }}
            </p>
            <p id="occupancy-error" class="attendance-occupancy-notice" role="status" hidden>Could not refresh occupancy. Showing the last available count.</p>
        </div>
        @if ($routePrefix === 'admin.')
            <form class="record-directory-filters attendance-capacity-form js-loading-form" method="POST" action="{{ route('admin.attendance.capacity.update') }}">
                @csrf
                @method('PUT')
                <div>
                    <label for="maximum_capacity">Maximum capacity</label>
                    <input id="maximum_capacity" name="maximum_capacity" type="number" min="1" max="1000000" step="1" value="{{ old('maximum_capacity', $maximumCapacity) }}" required>
                </div>
                <button class="record-directory-button" type="submit" data-loading-label="Saving...">Save capacity</button>
            </form>
        @endif
    </section>

    <section class="record-directory-panel" aria-labelledby="attendance-sessions-heading">
        <div class="record-directory-toolbar">
            <div class="record-directory-list-heading">
                <h2 id="attendance-sessions-heading">Attendance records</h2>
                <span>{{ number_format($attendances->total()) }} {{ Str::plural('session', $attendances->total()) }}{{ $hasFilters ? ' found' : '' }}</span>
            </div>
            <form class="record-directory-filters attendance-filters js-loading-form" method="GET" action="{{ route($routePrefix.'attendance.index') }}" aria-label="Filter attendance records">
                <div class="record-directory-search">
                    <label for="search">Member search</label>
                    <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name or email">
                </div>
                <div>
                    <label for="date_from">Check-in from</label>
                    <input id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div>
                    <label for="date_to">Check-in to</label>
                    <input id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div>
                    <label for="status">Session</label>
                    <select id="status" name="status">
                        <option value="">All sessions</option>
                        <option value="open" @selected(($filters['status'] ?? '') === 'open')>Open</option>
                        <option value="closed" @selected(($filters['status'] ?? '') === 'closed')>Closed</option>
                    </select>
                </div>
                <div>
                    <label for="source">Source</label>
                    <select id="source" name="source">
                        <option value="">All sources</option>
                        @foreach (['Staff-assisted', 'Member self-service'] as $option)
                            <option value="{{ $option }}" @selected(($filters['source'] ?? '') === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="record-directory-filter-actions">
                    <button class="record-directory-button" type="submit" data-loading-label="Filtering...">Apply filters</button>
                    @if ($hasFilters)
                        <a href="{{ route($routePrefix.'attendance.index') }}">Clear filters</a>
                    @endif
                </div>
            </form>
        </div>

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
                            $name = trim($member->first_name.' '.$member->last_name);
                            $isOpen = $attendance->check_out_at === null;
                        @endphp
                        <tr role="row">
                            <th scope="row" role="rowheader" class="record-directory-identity">
                                <a href="{{ route($routePrefix.'members.show', $member) }}">{{ $name }}</a>
                                <span>{{ $member->user->email }}</span>
                            </th>
                            <td role="cell">
                                <span class="record-directory-mobile-label" aria-hidden="true">Check-in</span>
                                <time datetime="{{ $attendance->check_in_at->toIso8601String() }}">{{ $attendance->check_in_at->format('M j, Y g:i A') }}</time>
                            </td>
                            <td role="cell">
                                <span class="record-directory-mobile-label" aria-hidden="true">Check-out</span>
                                @if ($isOpen)
                                    <span class="attendance-directory-unset">N/A</span>
                                @else
                                    <time datetime="{{ $attendance->check_out_at->toIso8601String() }}">{{ $attendance->check_out_at->format('M j, Y g:i A') }}</time>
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
                                            <button type="submit" aria-label="Check out {{ $name }}" data-loading-label="Checking out...">Check out</button>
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
    </section>
</div>

<script>
    (() => {
        const value = document.getElementById('occupancy-value');
        const description = document.getElementById('occupancy-description');
        const meter = document.getElementById('occupancy-meter');
        const warning = document.getElementById('occupancy-warning');
        const errorMessage = document.getElementById('occupancy-error');
        const formatter = new Intl.NumberFormat(document.documentElement.lang);

        async function refreshOccupancy() {
            try {
                const response = await fetch(value.dataset.occupancyEndpoint, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });
                if (!response.ok) {
                    throw new Error('Occupancy request failed');
                }

                const { occupancy, maximum_capacity: capacity, at_capacity: atCapacity } = await response.json();
                value.textContent = capacity === null
                    ? formatter.format(occupancy)
                    : formatter.format(occupancy) + ' / ' + formatter.format(capacity);
                description.textContent = capacity === null
                    ? 'People in the gym. No capacity limit configured.'
                    : 'People in the gym / maximum capacity';
                meter.hidden = capacity === null;
                meter.max = capacity ?? 1;
                meter.value = Math.min(occupancy, meter.max);
                const message = capacity !== null && occupancy > capacity
                    ? 'Over capacity. Valid check-ins are still allowed.'
                    : 'At capacity. Valid check-ins are still allowed.';
                if (warning.textContent.trim() !== message) {
                    warning.textContent = message;
                }
                warning.hidden = !atCapacity;
                errorMessage.hidden = true;
            } catch {
                errorMessage.hidden = false;
            }
        }

        refreshOccupancy();
        window.setInterval(refreshOccupancy, 5000);
    })();
</script>
@endsection
