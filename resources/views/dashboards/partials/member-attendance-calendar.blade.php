<section class="record-directory-panel member-dashboard-card" aria-labelledby="member-dashboard-calendar">
    <div class="record-directory-list-heading">
        <div>
            <h2 id="member-dashboard-calendar">Attendance activity</h2>
            @unless ($calendar['hasVisits'])
                <p class="record-directory-meta">No visits recorded in {{ $attendanceYear }}.</p>
            @endunless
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
            <div class="member-calendar-days" role="list" aria-label="Daily gym attendance">
                @foreach ($calendar['days'] as $day)
                    @if ($day['outside'])
                        <span class="member-calendar-day member-calendar-outside" aria-hidden="true"></span>
                    @else
                        @php
                            $status = match (true) {
                                $day['visited'] => 'visited',
                                $day['date']->gt($today) => 'upcoming',
                                default => 'no-visit',
                            };
                            $statusLabel = match ($status) {
                                'visited' => 'Gym day',
                                'upcoming' => 'Upcoming',
                                default => $day['date']->isSameDay($today) ? 'No visit yet' : 'No visit',
                            };
                            $label = $day['date']->format('l, M j, Y').' - '.$statusLabel;
                        @endphp
                        <span class="member-calendar-day member-calendar-{{ $status }}" role="listitem" title="{{ $label }}">
                            <span class="visually-hidden">{{ $label }}</span>
                        </span>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
    <div class="member-calendar-legend" role="group" aria-label="Attendance calendar legend">
        <span><i class="member-calendar-day member-calendar-visited" aria-hidden="true"></i> Gym day</span>
        <span><i class="member-calendar-day member-calendar-no-visit" aria-hidden="true"></i> No visit</span>
        @if ($attendanceYear === $currentAttendanceYear)
            <span><i class="member-calendar-day member-calendar-upcoming" aria-hidden="true"></i> Upcoming</span>
        @endif
    </div>
</section>
