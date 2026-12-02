<section class="record-directory-panel member-dashboard-card" aria-labelledby="member-dashboard-calendar">
    <div class="record-directory-list-heading">
        <h2 id="member-dashboard-calendar">Attendance activity</h2>
        <form class="member-dashboard-year" method="GET" action="{{ route('member.dashboard') }}#member-dashboard-calendar">
            <label for="attendance-year">Year</label>
            <select id="attendance-year" name="attendance_year" data-member-calendar-year>
                @foreach (range($today->year, $today->year - 5) as $year)
                    <option value="{{ $year }}" @selected($attendanceYear === $year)>{{ $year }}</option>
                @endforeach
            </select>
            <button class="record-directory-button" type="submit">Apply</button>
        </form>
    </div>

    @if (! $calendar['hasVisits'])
        <p class="record-directory-meta">No visits recorded in {{ $attendanceYear }}.</p>
    @endif
    <div class="member-calendar" style="--member-calendar-weeks: {{ $calendar['weekCount'] }}">
        <div class="member-calendar-weekdays" role="group" aria-label="Days of the week">
            @foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $weekday)
                <span><span aria-hidden="true">{{ $weekday[0] }}</span><span class="visually-hidden">{{ $weekday }}</span></span>
            @endforeach
        </div>
        <div class="member-calendar-scroll" role="region" tabindex="0" aria-label="{{ $attendanceYear }} attendance calendar by week">
            <div class="member-calendar-months" aria-hidden="true">
                @foreach ($calendar['months'] as $month)
                    <span style="grid-column: {{ $month['week'] }}">{{ $month['label'] }}</span>
                @endforeach
            </div>
            <div class="member-calendar-days" role="list" aria-label="Daily check-ins">
                @foreach ($calendar['days'] as $day)
                    @if ($day['outside'])
                        <span class="member-calendar-day member-calendar-outside" aria-hidden="true"></span>
                    @else
                        @php
                            $label = $day['date']->format('l, M j, Y').' - '.$day['count'].' '.Str::plural('visit', $day['count']);
                        @endphp
                        <span class="member-calendar-day member-calendar-level-{{ min(4, $day['count']) }}" role="listitem" title="{{ $label }}">
                            <span class="visually-hidden">{{ $label }}</span>
                        </span>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
    <div class="member-calendar-legend" role="group" aria-label="Visit intensity from no visits to four or more visits per day">
        <span>Less</span>
        @foreach (range(0, 4) as $level)
            <i class="member-calendar-day member-calendar-level-{{ $level }}" aria-hidden="true"></i>
        @endforeach
        <span>More</span>
    </div>
</section>
