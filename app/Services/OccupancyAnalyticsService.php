<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\GymClosure;
use Generator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class OccupancyAnalyticsService
{
    public function __construct(
        private readonly AttendanceService $attendance,
        private readonly GymHoursService $gymHours,
    ) {}

    public function live(Carbon $now, bool $includeTrend): array
    {
        $now = $now->copy()->setTimezone(Attendance::DISPLAY_TIMEZONE);
        $snapshot = $this->attendance->occupancy($now);
        $count = $snapshot['occupancy'];
        $capacity = $snapshot['maximum_capacity'];
        $ratio = $capacity === null ? null : $count * 100 / $capacity;
        $status = match (true) {
            $ratio === null => 'unconfigured',
            $ratio < 40 => 'quiet',
            $ratio < 70 => 'moderate',
            $ratio < 100 => 'busy',
            $count === $capacity => 'full',
            default => 'over',
        };

        $snapshot += [
            'available_slots' => $capacity === null ? null : max(0, $capacity - $count),
            'percentage' => $ratio === null ? null : round($ratio, 4),
            'status' => $status,
            'updated_at' => $now->toIso8601String(),
        ];

        if ($includeTrend) {
            $day = $now->copy()->startOfDay();
            $slots = $this->slots($day, $now, true)['samples'];
            $peaksByHour = [];
            foreach ($slots as $slot) {
                $hour = $slot['hour'];
                $peaksByHour[$hour] = max($peaksByHour[$hour] ?? 0, $slot['peak']);
            }
            $snapshot['today'] = [
                'date' => $day->toDateString(),
                'highest' => $slots === [] ? null : max(array_column($slots, 'peak')),
                'hours' => array_map(
                    fn (int $hour, int $peak): array => ['hour' => $hour, 'peak' => $peak],
                    array_keys($peaksByHour),
                    array_values($peaksByHour),
                ),
                'segments' => array_column($slots, 'points'),
            ];
        }

        return $snapshot;
    }

    public function history(Carbon $today, int $days): array
    {
        // Completed local days keep a partial current day from biasing hourly comparisons.
        $end = $today->copy()->setTimezone(Attendance::DISPLAY_TIMEZONE)->startOfDay();
        $start = $end->copy()->subDays($days);
        ['samples' => $samples, 'open' => $open] = $this->slots($start, $end);
        $hours = $week = $weekdays = $dates = [];
        $total = null;

        foreach ($samples as $slot) {
            $hour = $slot['hour'];
            $weekday = $slot['weekday'];
            $this->addSample($hours[$hour], $slot);
            $this->addSample($week[$weekday][$hour], $slot);
            $this->addSample($weekdays[$weekday], $slot);
            $this->addSample($dates[$slot['date']], $slot);
            $this->addSample($total, $slot);
        }

        // Use the actual hour keys from the operating intervals even when no records exist.
        $hourKeys = $this->hourKeys($open);

        $heatmap = [];
        foreach (range(1, 7) as $weekday) {
            $cells = [];
            foreach ($hourKeys as $hour) {
                $cells[] = [
                    'hour' => $hour,
                    'average' => $this->average($week[$weekday][$hour] ?? []),
                    'open' => isset($open[$weekday][$hour]),
                ];
            }
            $heatmap[] = ['weekday' => $weekday, 'cells' => $cells];
        }

        $recommended = null;
        foreach ($week as $weekday => $cells) {
            foreach ($cells as $hour => $sample) {
                $average = $sample['person_seconds'] / $sample['seconds'];
                if ($recommended === null || $average < $recommended['average']) {
                    $recommended = ['weekday' => $weekday, 'hour' => $hour, 'minute' => $sample['first_open_minute'], 'average' => $average];
                }
            }
        }
        if ($recommended !== null) {
            $recommended['average'] = round($recommended['average'], 1);
        }

        $daily = [];
        for ($date = $start->copy(); $date->lt($end); $date->addDay()) {
            $label = $date->toDateString();
            $daily[] = ['date' => $label, 'average' => $this->average($dates[$label] ?? [])];
        }

        return [
            'days' => $days,
            'from' => $start->toDateString(),
            'through' => $end->copy()->subDay()->toDateString(),
            'average' => $this->average($total ?? []),
            'highest' => $samples === [] ? null : max(array_column($samples, 'peak')),
            'busiest_hour' => $this->extreme($hours, true),
            'least_busy_hour' => $this->extreme($hours, false),
            'busiest_weekday' => $this->extreme($weekdays, true),
            'least_busy_weekday' => $this->extreme($weekdays, false),
            'recommended' => $recommended,
            'daily' => $daily,
            'hours' => array_map(fn (int $hour): array => [
                'hour' => $hour, 'average' => $this->average($hours[$hour] ?? []),
            ], $hourKeys),
            'heatmap' => $heatmap,
        ];
    }

    private function hourKeys(array $open): array
    {
        $hours = [];
        foreach ($open as $day) {
            $hours += $day;
        }
        $hours = array_keys($hours);
        sort($hours);

        return $hours;
    }

    private function slots(Carbon $start, Carbon $end, bool $includePoints = false): array
    {
        $schedules = $this->gymHours->weeklySchedules();
        ['windows' => $windows, 'open' => $open] = $this->slotWindows($start, $end, $schedules);
        $eventEnd = $includePoints ? $end->copy()->addSecond() : $end;
        $events = $windows === [] ? [] : $this->events($start, $eventEnd, $schedules);
        $samples = [];
        $counts = array_values($events);
        $times = array_keys($events);
        $event = $occupancy = 0;

        foreach ($windows as ['date' => $date, 'weekday' => $weekday, 'hour' => $hour, 'minute' => $minute, 'from' => $from, 'stop' => $stop, 'continues' => $continues]) {
            while (isset($times[$event]) && $times[$event] <= $from) {
                $occupancy += $counts[$event++];
            }
            $points = $includePoints ? [[$from, $occupancy]] : [];
            $peak = $occupancy;
            $previous = $from;
            $personSeconds = 0;
            while (isset($times[$event]) && $times[$event] < $stop) {
                $time = $times[$event];
                $personSeconds += ($time - $previous) * $occupancy;
                $occupancy += $counts[$event++];
                $peak = max($peak, $occupancy);
                $previous = $time;
                if ($includePoints) {
                    $points[] = [$time, $occupancy];
                }
            }
            if ($includePoints) {
                $lastOccupancy = $occupancy + ($continues ? ($events[$stop] ?? 0) : 0);
                $points[] = [$stop, $lastOccupancy];
                $peak = max($peak, $lastOccupancy);
            }
            $samples[] = [
                'date' => $date, 'weekday' => $weekday, 'hour' => $hour,
                'minute' => $minute, 'seconds' => $stop - $from,
                'person_seconds' => $personSeconds + ($stop - $previous) * $occupancy,
                'peak' => $peak, 'points' => $points,
            ];
        }

        return ['samples' => $samples, 'open' => $open];
    }

    private function slotWindows(Carbon $start, Carbon $end, Collection $schedules): array
    {
        if ($schedules->isEmpty()) {
            return ['windows' => [], 'open' => []];
        }

        $closures = GymClosure::query()->where('start_datetime', '<', $end->copy()->utc())
            ->where('end_datetime', '>', $start->copy()->utc())->get(['start_datetime', 'end_datetime']);
        $firstCheckIn = Attendance::query()->where('check_in_at', '<', $end->copy()->utc())
            ->where(fn ($query) => $query->whereNull('check_out_at')->orWhereColumn('check_out_at', '>', 'check_in_at'))
            ->min('check_in_at');
        $recordingStart = $firstCheckIn === null ? $end->timestamp : Carbon::parse($firstCheckIn, 'UTC')->timestamp;
        $windows = $open = [];

        for ($day = $start->copy()->startOfDay(); $day->lt($end); $day->addDay()) {
            $weekday = $day->dayOfWeekIso;
            $date = $day->toDateString();
            foreach ($this->gymHours->openIntervals($day, $schedules, $closures) as $interval) {
                $intervalEnd = min($interval['end']->timestamp, $end->timestamp);
                $cursor = $interval['start']->copy();
                while ($cursor->timestamp < $intervalEnd) {
                    $hour = $cursor->hour;
                    $minute = $cursor->minute;
                    $stop = min($cursor->copy()->startOfHour()->addHour()->timestamp, $intervalEnd);
                    $open[$weekday][$hour] = true;
                    $from = max($start->timestamp, $cursor->timestamp, $recordingStart);
                    $cursor->setTimestamp($stop);
                    if ($from >= $stop) {
                        continue;
                    }

                    $windows[] = [
                        'date' => $date, 'weekday' => $weekday, 'hour' => $hour,
                        'minute' => $minute, 'from' => $from, 'stop' => $stop,
                        'continues' => $stop === $end->timestamp && $interval['end']->gt($end),
                    ];
                }
            }
        }

        return ['windows' => $windows, 'open' => $open];
    }

    private function events(Carbon $start, Carbon $end, Collection $schedules): array
    {
        $events = [];
        foreach ($this->visitIntervals($start, $end, $schedules) as ['from' => $from, 'to' => $to]) {
            $events[$from] = ($events[$from] ?? 0) + 1;
            $events[$to] = ($events[$to] ?? 0) - 1;
        }
        ksort($events);

        return array_filter($events);
    }

    private function visitIntervals(Carbon $start, Carbon $end, Collection $schedules): Generator
    {
        $previous = null;
        $sessions = Attendance::query()->where('check_in_at', '<', $end->copy()->utc())
            ->where(fn ($query) => $query->where('check_out_at', '>', $start->copy()->utc())
                ->orWhere(fn ($open) => $open->whereNull('check_out_at')->where('check_in_at', '>=', $start->copy()->utc())))
            ->orderBy('member_id')->orderBy('check_in_at')->orderBy('attendance_id')
            ->select(['member_id', 'check_in_at', 'check_out_at'])->cursor();

        foreach ($sessions as $session) {
            $checkIn = $session->check_in_at;
            $checkOut = $session->check_out_at;
            if ($checkOut === null) {
                $checkOut = $this->gymHours->attendanceClosingTime($checkIn, $schedules)
                    ?? $checkIn->copy()->setTimezone(Attendance::DISPLAY_TIMEZONE)->addDay()->startOfDay();
            }
            $from = max($start->timestamp, $checkIn->timestamp);
            $to = min($end->timestamp, $checkOut->timestamp);
            if ($from >= $to) {
                continue;
            }

            // Merge overlapping visits for each member before counting simultaneous attendance.
            if ($previous !== null && $previous['member'] === $session->member_id && $previous['to'] >= $from) {
                $previous['to'] = max($previous['to'], $to);

                continue;
            }
            if ($previous !== null) {
                yield $previous;
            }
            $previous = ['member' => $session->member_id, 'from' => $from, 'to' => $to];
        }
        if ($previous !== null) {
            yield $previous;
        }
    }

    private function addSample(?array &$total, array $slot): void
    {
        $total ??= ['seconds' => 0, 'person_seconds' => 0, 'first_open_minute' => $slot['minute']];
        $total['seconds'] += $slot['seconds'];
        $total['person_seconds'] += $slot['person_seconds'];
        $total['first_open_minute'] = min($total['first_open_minute'], $slot['minute']);
    }

    private function average(array $sample): ?float
    {
        return $sample === [] ? null : round($sample['person_seconds'] / $sample['seconds'], 1);
    }

    private function extreme(array $samples, bool $highest): ?int
    {
        ksort($samples);
        $averages = array_map(fn (array $sample): float => $sample['person_seconds'] / $sample['seconds'], $samples);

        return $averages === [] ? null : array_search($highest ? max($averages) : min($averages), $averages, true);
    }
}
