<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Membership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardMetricsService
{
    public function __construct(private readonly AttendanceService $attendanceService) {}

    public function attendanceSummary(Carbon $today, Carbon $now): array
    {
        return [
            'checkInsToday' => Attendance::query()->where('check_in_at', '>=', $today->copy()->startOfDay())->where('check_in_at', '<=', $now)->count(),
            'currentlyInGym' => $this->attendanceService->currentOccupancy($now),
            'asOf' => $now,
        ];
    }

    public function activeMemberships(Carbon $today): Builder
    {
        return Membership::query()->where('membership_status', 'Active')->whereDate('start_date', '<=', $today->toDateString())->whereDate('end_date', '>=', $today->toDateString());
    }

    public function expiringMemberships(Carbon $today, Carbon $limit): Builder
    {
        $candidates = $this->activeMemberships($today)->whereDate('end_date', '<=', $limit->toDateString());
        $terms = (clone $candidates)->get();
        $continuations = $this->coverageTerms($terms->pluck('member_id'), $today)
            ->whereDate('start_date', '<=', $limit->copy()->addDay()->toDateString())
            ->get()
            ->groupBy('member_id');

        $expiring = $terms->filter(fn (Membership $term): bool =>
            $this->coverageEnd($term, $continuations->get($term->member_id, collect()))->lte($limit));

        return $candidates->whereIntegerInRaw('membership_id', $expiring->modelKeys());
    }

    public function coverageTerms(Collection $memberIds, Carbon $today): Builder
    {
        return Membership::query()
            ->whereIn('member_id', $memberIds->unique()->values())
            ->where('membership_status', 'Active')
            ->whereDate('end_date', '>=', $today->toDateString())
            ->orderBy('start_date');
    }

    public function coverageEnd(Membership $term, Collection $continuations): Carbon
    {
        $end = $term->end_date;
        if (! in_array($term->display_status, ['Active', 'Upcoming'], true)) {
            return $end;
        }

        foreach ($continuations as $continuation) {
            if ($continuation->start_date->gt($end->copy()->addDay())) {
                break;
            }

            if ($continuation->end_date->gt($end)) {
                $end = $continuation->end_date;
            }
        }

        return $end;
    }
}
