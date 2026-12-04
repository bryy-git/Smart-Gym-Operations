<section class="record-directory-panel member-dashboard-card" aria-labelledby="member-dashboard-calendar">
    <div class="record-directory-list-heading">
        <div>
            <h2 id="member-dashboard-calendar">Attendance activity</h2>
            @if ($calendar['activeDays'] > 0)
                @php
                    $totalHours = intdiv($calendar['totalSeconds'], 3600);
                    $totalMinutes = intdiv($calendar['totalSeconds'] % 3600, 60);
                    $totalGymTime = $totalHours > 0 ? $totalHours.' h '.$totalMinutes.' min' : ($totalMinutes > 0 ? $totalMinutes.' min' : '< 1 min');
                @endphp
                <p class="record-directory-meta">{{ number_format($calendar['activeDays']) }} {{ Str::plural('active day', $calendar['activeDays']) }} · {{ $totalGymTime }} at the gym</p>
            @else
                <p class="record-directory-meta">No gym time recorded in {{ $attendanceYear }}.</p>
            @endif
        </div>
        <form class="member-dashboard-year" method="GET" action="{{ route('member.dashboard') }}#member-dashboard-calendar">
            <label for="attendance-year">Year</label>
            <select id="attendance-year" name="attendance_year" data-member-calendar-year>
                @foreach (range($currentAttendanceYear, $currentAttendanceYear - 5) as $year)
                    <option value="{{ $year }}" @selected($attendanceYear === $year)>{{ $year }}</option>
                @endforeach
            </select>
            <button class="record-directory-button" type="submit">Apply</button>
        </form>
    </div>

    <div class="member-calendar" style="--member-calendar-weeks: {{ $calendar['weekCount'] }}">
        <div class="member-calendar-weekdays" role="group" aria-label="Days of the week">
            @foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $weekday)
                <span><span aria-hidden="true">{{ $weekday[0] }}</span><span class="visually-hidden">{{ $weekday }}</span></span>
            @endforeach
        </div>
        <div class="member-calendar-scroll" role="region" tabindex="0" aria-label="{{ $attendanceYear }} attendance calendar by week">
            <div class="member-calendar-months" aria-hidden="true">
                @foreach ($calendar['months'] as $month)
                    <span style="grid-column: {{ $month['week'] }}" @if ($attendanceYear === $currentAttendanceYear && $loop->iteration === $today->month) data-current-calendar-month @endif>{{ $month['label'] }}</span>
                @endforeach
            </div>
            <div class="member-calendar-days" role="list" aria-label="Daily time in the gym">
                @foreach ($calendar['days'] as $day)
                    @if ($day['outside'])
                        <span class="member-calendar-day member-calendar-outside" aria-hidden="true"></span>
                    @else
                        @php
                            $seconds = $day['seconds'];
                            $hours = intdiv($seconds, 3600);
                            $minutes = intdiv($seconds % 3600, 60);
                            $duration = $hours > 0 || $seconds === 0 ? $hours.' '.Str::plural('hour', $hours) : '';
                            if ($minutes > 0) {
                                $duration .= ' '.$minutes.' '.Str::plural('minute', $minutes);
                            }
                            if ($seconds > 0 && $seconds < 60) {
                                $duration = 'less than 1 minute';
                            }
                            $label = $day['date']->format('l, M j, Y').' - '.trim($duration);
                            $level = $seconds === 0 ? 0 : min(4, $hours + 1);
                        @endphp
                        <span class="member-calendar-day member-calendar-level-{{ $level }}" role="listitem" title="{{ $label }}">
                            <span class="visually-hidden">{{ $label }}</span>
                        </span>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
    <div class="member-calendar-legend" role="group" aria-label="Daily gym time from zero to three or more hours">
        <span>0 hrs</span>
        @foreach (['0 hours', 'Under 1 hour', '1 to under 2 hours', '2 to under 3 hours', '3 or more hours'] as $level => $range)
            <i class="member-calendar-day member-calendar-level-{{ $level }}" title="{{ $range }}" aria-hidden="true"></i>
        @endforeach
        <span>3+ hrs</span>
    </div>
</section>
