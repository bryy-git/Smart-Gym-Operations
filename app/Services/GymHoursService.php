<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\GymClosure;
use App\Models\OperatingSchedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class GymHoursService
{
    public function today(Carbon $now, Collection $closures): array
    {
        $now = $now->copy()->setTimezone(Attendance::DISPLAY_TIMEZONE);
        $today = $now->copy()->startOfDay();
        $tomorrow = $today->copy()->addDay();
        $schedules = $this->weeklySchedules();
        $intervals = $this->openIntervals($today, $schedules, $closures);
        $remaining = collect($intervals)->first(fn (array $interval): bool => $interval['end']->gt($now));
        $isOpen = $remaining !== null && $remaining['start']->lte($now);
        $closure = $closures->first(fn (GymClosure $closure): bool =>
            $closure->start_datetime->lt($tomorrow) && $closure->end_datetime->gt($now));

        return [
            'date' => $today,
            'intervals' => $intervals,
            'closesAt' => $isOpen ? $remaining['end'] : null,
            'opensAt' => $isOpen ? null : ($remaining['start'] ?? $this->nextOpening($tomorrow, $schedules, $closures)),
            'closure' => $closure,
        ];
    }

    public function weeklySchedules(): Collection
    {
        return OperatingSchedule::query()
            ->where('is_open', true)
            ->whereColumn('opening_time', '<', 'closing_time')
            ->orderBy('opening_time')
            ->get()
            ->groupBy('day_of_week');
    }

    public function attendanceClosingTime(Carbon $checkIn, Collection $schedules): ?Carbon
    {
        $local = $checkIn->copy()->setTimezone(Attendance::DISPLAY_TIMEZONE);
        $closing = collect($schedules->get($local->dayOfWeekIso, []))
            ->pluck('closing_time')
            ->filter(fn (string $time): bool => $time > $local->format('H:i:s'))
            ->min();

        return $closing === null ? null : $local->setTimeFromTimeString($closing);
    }

    public function openIntervals(Carbon $date, Collection $schedules, Collection $closures): array
    {
        $intervals = [];
        foreach ($schedules->get($date->dayOfWeekIso, []) as $schedule) {
            $start = $date->copy()->setTimeFromTimeString($schedule->opening_time);
            $end = $date->copy()->setTimeFromTimeString($schedule->closing_time);
            $previous = array_key_last($intervals);
            if ($previous !== null && $start->lte($intervals[$previous]['end'])) {
                $intervals[$previous]['end'] = $end->max($intervals[$previous]['end']);
            } else {
                $intervals[] = ['start' => $start, 'end' => $end];
            }
        }

        foreach ($closures as $closure) {
            $remaining = [];
            foreach ($intervals as $interval) {
                $start = $interval['start'];
                $end = $interval['end'];
                if ($closure->end_datetime->lte($start) || $closure->start_datetime->gte($end)) {
                    $remaining[] = $interval;

                    continue;
                }

                if ($closure->start_datetime->gt($start)) {
                    $remaining[] = ['start' => $start, 'end' => $closure->start_datetime->setTimezone($date->timezone)];
                }
                if ($closure->end_datetime->lt($end)) {
                    $remaining[] = ['start' => $closure->end_datetime->setTimezone($date->timezone), 'end' => $end];
                }
            }
            $intervals = $remaining;
        }

        return $intervals;
    }

    private function nextOpening(Carbon $date, Collection $schedules, Collection $closures): ?Carbon
    {
        if ($schedules->isEmpty()) {
            return null;
        }

        $lastClosureEnd = $closures->max('end_datetime');
        $limit = $lastClosureEnd === null ? $date : $date->max($lastClosureEnd);
        $limit = $limit->copy()->addWeek();

        while ($date->lt($limit)) {
            $allDayClosure = $closures->first(fn (GymClosure $closure): bool =>
                $closure->start_datetime->lte($date) && $closure->end_datetime->gte($date->copy()->addDay()));
            if ($allDayClosure !== null) {
                $date = $allDayClosure->end_datetime->setTimezone($date->timezone)->startOfDay();

                continue;
            }

            $intervals = $this->openIntervals($date, $schedules, $closures);
            if ($intervals !== []) {
                return $intervals[0]['start'];
            }
            $date = $date->copy()->addDay();
        }

        return null;
    }
}
