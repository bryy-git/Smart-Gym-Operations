@extends('layouts.account')

@section('title', 'My Attendance')

@section('content')
<x-record-page class="member-record-directory" data-bs-theme="dark" title="My Attendance" description="Check in, check out, and review your gym visits.">
    <section class="record-directory-panel record-directory-toolbar member-attendance-session" aria-labelledby="member-attendance-session">
        <div>
            <div class="record-directory-list-heading">
                <h2 id="member-attendance-session">Current session</h2>
                <span @class(['record-directory-status', 'record-directory-status-active' => $openAttendance !== null])>
                    {{ $openAttendance !== null ? 'Checked in' : 'Not checked in' }}
                </span>
            </div>
            <p class="record-directory-meta">
                @if ($openAttendance !== null)
                    Checked in at <time datetime="{{ $openAttendance->check_in_at->toIso8601String() }}">{{ $openAttendance->check_in_at->copy()->setTimezone(\App\Models\Attendance::DISPLAY_TIMEZONE)->format('M j, Y g:i A') }}</time>.
                @elseif ($hasValidMembership)
                    Your membership is valid today. Check in when you arrive at the gym.
                @else
                    Check-in requires an active member account and a membership valid today.
                @endif
            </p>
        </div>
        @if ($openAttendance !== null || $hasValidMembership)
            <form class="record-directory-actions" method="POST"
                action="{{ $openAttendance !== null ? route('member.attendance.check-out', $openAttendance) : route('member.attendance.check-in') }}">
                @csrf
                <button class="record-directory-button record-directory-primary" type="submit">{{ $openAttendance !== null ? 'Check out' : 'Check in' }}</button>
            </form>
        @endif
    </section>

    <x-record-table id="member-attendance-history" heading="Attendance history" noun="visit" :records="$attendances"
        pagination-view="pagination::bootstrap-5" :columns="['Check-in', 'Check-out', 'Source', 'Status', 'Actions']" empty="No attendance records are available.">
        @foreach ($attendances as $attendance)
            <tr role="row">
                <x-record-cell label="Check-in">
                    <time datetime="{{ $attendance->check_in_at->toIso8601String() }}">
                        {{ $attendance->check_in_at->copy()->setTimezone(\App\Models\Attendance::DISPLAY_TIMEZONE)->format('M j, Y') }}
                        <span class="record-directory-meta">{{ $attendance->check_in_at->copy()->setTimezone(\App\Models\Attendance::DISPLAY_TIMEZONE)->format('g:i A') }}</span>
                    </time>
                </x-record-cell>
                <x-record-cell label="Check-out">
                    @if ($attendance->check_out_at)
                        <time datetime="{{ $attendance->check_out_at->toIso8601String() }}">
                            {{ $attendance->check_out_at->copy()->setTimezone(\App\Models\Attendance::DISPLAY_TIMEZONE)->format('M j, Y') }}
                            <span class="record-directory-meta">{{ $attendance->check_out_at->copy()->setTimezone(\App\Models\Attendance::DISPLAY_TIMEZONE)->format('g:i A') }}</span>
                        </time>
                    @else
                        <span class="record-directory-meta">N/A</span>
                    @endif
                </x-record-cell>
                <x-record-cell label="Source">{{ $attendance->attendance_source }}</x-record-cell>
                <x-record-cell label="Status">
                    <span @class(['record-directory-status', 'record-directory-status-active' => $attendance->check_out_at === null])>
                        {{ $attendance->check_out_at === null ? 'Open' : 'Closed' }}
                    </span>
                </x-record-cell>
                <x-record-cell label="Actions">
                    <a class="record-directory-button" href="{{ route('member.concerns.create', ['category' => 'Attendance', 'attendance_id' => $attendance->attendance_id]) }}">Report issue</a>
                </x-record-cell>
            </tr>
        @endforeach
    </x-record-table>
</x-record-page>
@endsection
