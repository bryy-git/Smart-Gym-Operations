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
            <p>Monitor gym occupancy and manage check-in and check-out records. Times are shown in Philippine time.</p>
        </div>
        <a class="record-directory-button record-directory-primary" href="{{ route($routePrefix.'attendance.check-in.create') }}">Staff-assisted check-in</a>
    </header>

    <section class="record-directory-panel attendance-occupancy" aria-labelledby="occupancy-heading">
        <div class="attendance-occupancy-summary">
            <h2 id="occupancy-heading">Current occupancy</h2>
            <p id="occupancy-value" class="attendance-occupancy-value" data-attendance-revision="{{ $revision }}">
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

    <dl class="record-directory-summary attendance-session-summary" aria-label="Attendance session totals">
        <div><dt>Member sessions</dt><dd>{{ number_format($memberSessionCount) }}</dd></div>
        <div><dt>Non-member / Walk-in sessions</dt><dd>{{ number_format($walkInSessionCount) }}</dd></div>
        <div><dt>Total sessions</dt><dd>{{ number_format($totalSessionCount) }}</dd></div>
    </dl>

    <section class="record-directory-panel" aria-labelledby="attendance-sessions-heading">
        <div class="record-directory-toolbar">
            <div class="record-directory-list-heading">
                <h2 id="attendance-sessions-heading">Attendance records</h2>
                <span id="attendance-session-count" aria-live="polite">{{ number_format($attendances->total()) }} {{ Str::plural('session', $attendances->total()) }}{{ $hasFilters ? ' found' : '' }}</span>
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
                        @foreach (['Staff-assisted', 'Member self-service', 'RFID'] as $option)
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

        @include('attendance.records')
    </section>
</div>

@endsection
