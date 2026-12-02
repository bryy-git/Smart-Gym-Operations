@php
    $maxCheckIns = max(array_column($attendanceChart, 'value'));
    $maxMonthlyPayments = max(array_column($revenueChart, 'value'));
    $attendanceTickTarget = max(1, $maxCheckIns / 4);
    $attendanceTickMagnitude = 10 ** floor(log10($attendanceTickTarget));
    $attendanceTickStep = $attendanceTickMagnitude * match (true) {
        $attendanceTickTarget <= $attendanceTickMagnitude => 1,
        $attendanceTickTarget <= 2 * $attendanceTickMagnitude => 2,
        $attendanceTickTarget <= 5 * $attendanceTickMagnitude => 5,
        default => 10,
    };
    $attendanceMax = 4 * $attendanceTickStep;
    $lastAttendanceIndex = count($attendanceChart) - 1;
    $attendanceChartX = fn ($index) => $lastAttendanceIndex === 0 ? 350 : 700 * $index / $lastAttendanceIndex;
    $attendanceLabelIntervals = min(6, $lastAttendanceIndex);
    $attendanceLabelIndexes = array_map(
        fn ($interval) => (int) round($interval * $lastAttendanceIndex / max(1, $attendanceLabelIntervals)),
        range(0, $attendanceLabelIntervals),
    );
    $attendanceDateFormat = $attendanceChartEnd->year === $attendanceToday->year ? 'M j' : 'M j, Y';
    $attendanceUnit = $attendanceDaysPerPoint === 1 ? 'member' : 'member visit';
    $attendanceRangeLabel = $attendanceChartEnd->format($attendanceDateFormat);
    if (! $attendanceChartStart->isSameDay($attendanceChartEnd)) {
        $attendanceStartFormat = $attendanceChartStart->year === $attendanceChartEnd->year ? 'M j' : 'M j, Y';
        $attendanceRangeLabel = $attendanceChartStart->format($attendanceStartFormat).' – '.$attendanceRangeLabel;
    }
    $attendanceResetUrl = ($attendanceDates !== [] || $attendanceDays !== 7)
        ? route($routePrefix.'.dashboard', ['revenue_range' => $revenueMonths]).'#gym-activity'
        : null;

    $paymentTickStep = max(1, ceil($maxMonthlyPayments / 4));
    $paymentChartMax = $paymentTickStep * 4;
@endphp

<section id="admin-analytics" class="admin-overview-trends" aria-labelledby="admin-analytics-title">
    <h2 id="admin-analytics-title">Trends</h2>
    <div class="admin-overview-chart-grid">
        <figure id="gym-activity" class="admin-overview-card admin-overview-chart">
            <figcaption class="admin-chart-heading">
                <h3>Attendance trends</h3>
                @if ($attendanceDateErrors->isEmpty())
                    <button class="admin-date-trigger" type="button" data-attendance-date-trigger hidden
                        aria-label="Attendance date range: {{ $attendanceRangeLabel }}" aria-haspopup="dialog" aria-controls="attendance-date-picker">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>
                        </svg>
                        {{ $attendanceRangeLabel }}
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m7 10 5 5 5-5"/>
                        </svg>
                    </button>
                @endif
            </figcaption>
            <form class="admin-attendance-filter" id="attendance-date-filter" action="{{ route($routePrefix.'.dashboard') }}#gym-activity" method="get" autocomplete="off" aria-label="Filter gym attendance by date">
                <input type="hidden" name="revenue_range" value="{{ $revenueMonths }}">
                @foreach (['attendance_from' => ['Start date', $attendanceChartStart], 'attendance_to' => ['End date', $attendanceChartEnd]] as $name => [$label, $date])
                    <div class="admin-attendance-filter-field">
                        <label for="{{ $name }}">{{ $label }}</label>
                        <input type="date" id="{{ $name }}" name="{{ $name }}"
                            value="{{ array_key_exists($name, $attendanceDates) ? (is_string($attendanceDates[$name]) ? $attendanceDates[$name] : '') : $date->toDateString() }}"
                            max="{{ $attendanceToday->toDateString() }}" required
                            @if ($attendanceDateErrors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif>
                        @if ($attendanceDateErrors->has($name))
                            <span id="{{ $name }}-error" class="admin-attendance-filter-error">{{ $attendanceDateErrors->first($name) }}</span>
                        @endif
                    </div>
                @endforeach
                <div class="admin-attendance-filter-actions">
                    <button type="submit">Apply</button>
                    @if ($attendanceResetUrl)
                        <a href="{{ $attendanceResetUrl }}">Reset</a>
                    @endif
                </div>
            </form>
            @if ($attendanceDateErrors->isEmpty())
                <dialog id="attendance-date-picker" class="admin-date-picker" aria-labelledby="attendance-date-picker-title">
                    <div class="admin-date-picker-header">
                        <h4 id="attendance-date-picker-title">Select date range</h4>
                        <button type="button" class="admin-date-icon" data-date-close aria-label="Close date picker">&times;</button>
                    </div>
                    <div class="admin-date-picker-month">
                        <button type="button" class="admin-date-icon" data-date-prev aria-label="Previous month">&lsaquo;</button>
                        <span id="attendance-date-month" aria-live="polite"></span>
                        <button type="button" class="admin-date-icon" data-date-next aria-label="Next month">&rsaquo;</button>
                    </div>
                    <div class="admin-date-weekdays" aria-hidden="true">
                        @foreach (['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'] as $weekday)
                            <span>{{ $weekday }}</span>
                        @endforeach
                    </div>
                    <div class="admin-date-days" data-date-days role="group" aria-labelledby="attendance-date-month"></div>
                    <p class="admin-date-status" data-date-status aria-live="polite"></p>
                    <div class="admin-date-picker-footer">
                        @if ($attendanceResetUrl)
                            <a href="{{ $attendanceResetUrl }}" aria-label="Reset to the last 7 days">Reset</a>
                        @endif
                        <button type="button" class="admin-date-apply" data-date-apply>Apply</button>
                    </div>
                </dialog>
            @endif
            @if ($attendanceDateErrors->isNotEmpty())
                <p class="admin-chart-footnote" role="status">Showing {{ $attendanceChartStart->format('M j, Y') }} to {{ $attendanceChartEnd->format('M j, Y') }}.</p>
            @endif
            @if ($maxCheckIns === 0)
                <p class="admin-overview-empty">No check-ins recorded in this period.</p>
            @else
                <div class="admin-line-chart" aria-hidden="true">
                    <div class="admin-attendance-chart-meta">
                        <span class="admin-attendance-axis-title">
                            {{ $attendanceDaysPerPoint === 1 ? 'Unique members per day' : 'Daily attendance totals (up to '.$attendanceDaysPerPoint.' days per period)' }}
                        </span>
                    </div>
                    <div class="admin-attendance-plot">
                        <svg viewBox="0 0 700 250" preserveAspectRatio="none" aria-hidden="true">
                            <defs><linearGradient id="attendanceFill" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="currentColor" stop-opacity=".32"/><stop offset="1" stop-color="currentColor" stop-opacity="0"/></linearGradient></defs>
                            @for ($tick = 0; $tick <= 4; $tick++)
                                <line class="admin-chart-gridline" x1="0" x2="700" y1="{{ 220 - ($tick * 45) }}" y2="{{ 220 - ($tick * 45) }}"/>
                            @endfor
                            @if ($lastAttendanceIndex > 0)
                                <polygon class="admin-chart-area" points="0,220 @foreach ($attendanceChart as $index => $point) {{ $attendanceChartX($index) }},{{ 220 - (($point['value'] / $attendanceMax) * 180) }} @endforeach 700,220"/>
                                <polyline class="admin-chart-line" points="@foreach ($attendanceChart as $index => $point) {{ $attendanceChartX($index) }},{{ 220 - (($point['value'] / $attendanceMax) * 180) }} @endforeach"/>
                            @endif
                            @foreach ($attendanceChart as $index => $point)
                                <circle class="admin-chart-dot" cx="{{ $attendanceChartX($index) }}" cy="{{ 220 - (($point['value'] / $attendanceMax) * 180) }}" r="{{ $lastAttendanceIndex < 14 ? 5 : 3 }}">
                                    <title>{{ $point['detail'] }}: {{ $point['value'] }} {{ Str::plural($attendanceUnit, $point['value']) }}</title>
                                </circle>
                            @endforeach
                        </svg>
                        @for ($tick = 0; $tick <= 4; $tick++)
                            <span class="admin-attendance-tick" style="top: {{ (220 - ($tick * 45)) / 2.5 }}%;">{{ number_format($tick * $attendanceTickStep) }}</span>
                        @endfor
                        <div class="admin-attendance-dates">
                            @foreach ($attendanceLabelIndexes as $index)
                                <span style="left: {{ $attendanceChartX($index) / 7 }}%;">{{ $attendanceChart[$index]['period'] }}</span>
                            @endforeach
                        </div>
                    </div>
                    <span class="admin-attendance-axis-title admin-attendance-axis-title--date">{{ $attendanceDaysPerPoint === 1 ? 'Date' : 'Period start date' }}</span>
                </div>
                <p class="admin-chart-footnote">Each member counts once per day (Philippine time).</p>
                <details class="admin-overview-chart-values">
                    <summary>Attendance data</summary>
                    <dl>
                        @foreach ($attendanceChart as $point)
                            <div><dt>{{ $point['detail'] }}</dt><dd>{{ $point['value'] }} {{ Str::plural($attendanceUnit, $point['value']) }}</dd></div>
                        @endforeach
                    </dl>
                </details>
            @endif
        </figure>

        <figure id="payment-trends" class="admin-overview-card admin-overview-chart">
            <figcaption class="admin-chart-heading">
                <h3>Payments received</h3>
                <form class="admin-overview-payment-filter" method="get" action="{{ route($routePrefix.'.dashboard') }}#payment-trends">
                    @if ($hasCustomAttendanceRange)
                        <input type="hidden" name="attendance_from" value="{{ $attendanceChartStart->toDateString() }}">
                        <input type="hidden" name="attendance_to" value="{{ $attendanceChartEnd->toDateString() }}">
                    @elseif ($attendanceDays !== 7)
                        <input type="hidden" name="attendance_range" value="{{ $attendanceDays }}">
                    @endif
                    <div class="admin-overview-payment-period" role="group" aria-label="Payment history">
                        @foreach ([6, 12] as $months)
                            <button class="admin-overview-button" type="submit" name="revenue_range" value="{{ $months }}"
                                aria-pressed="{{ $revenueMonths === $months ? 'true' : 'false' }}">Last {{ $months }} months</button>
                        @endforeach
                    </div>
                </form>
            </figcaption>
            @if ($maxMonthlyPayments <= 0)
                <p class="admin-overview-empty">No payment records in this period.</p>
            @else
                <div class="admin-overview-bars" aria-hidden="true">
                    <div class="admin-overview-bar-axis">
                        @for ($tick = 4; $tick >= 0; $tick--)
                            <span>₱{{ number_format($tick * $paymentTickStep) }}</span>
                        @endfor
                    </div>
                    <div class="admin-overview-bar-plot" style="--month-count: {{ count($revenueChart) }}">
                        @foreach ($revenueChart as $month)
                            <div class="admin-overview-bar-column">
                                <div class="admin-overview-bar" title="{{ $month['period'] }} &middot; ₱{{ number_format($month['value'], 2) }}" style="--bar-height: {{ $month['value'] / $paymentChartMax * 100 }}%"></div>
                                <span @class(['admin-overview-bar-label', 'admin-overview-bar-label--alternate' => count($revenueChart) > 6 && ($loop->even || $loop->remaining === 1) && ! $loop->last])>{{ $month['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <details class="admin-overview-chart-values">
                    <summary>Monthly payment totals</summary>
                    <dl>
                        @foreach ($revenueChart as $month)
                            <div><dt>{{ $month['period'] }}</dt><dd>₱{{ number_format($month['value'], 2) }}</dd></div>
                        @endforeach
                    </dl>
                </details>
            @endif
        </figure>
    </div>
</section>
