<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipRequest;
use App\Models\Notification;
use App\Models\Payment;
use App\Services\AttendanceService;
use App\Services\ClosureAnnouncementService;
use App\Services\DashboardMetricsService;
use App\Services\GymHoursService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function admin(Request $request, DashboardMetricsService $metrics): View
    {
        $today = today();
        $now = now();
        $overview = $this->operationsDashboardData($request, $metrics, $today, $now);

        return view('dashboards.admin', $overview + [
            'activities' => ActivityLog::query()
                ->where('member_visible', false)
                ->with('user')
                ->orderByDesc('created_at')
                ->orderByDesc('activity_id')
                ->limit(8)
                ->get(),
            'unreadNotificationCount' => Notification::query()
                ->where('user_id', request()->user()->user_id)
                ->where('is_read', false)
                ->count(),
        ]);
    }

    private function operationsDashboardData(Request $request, DashboardMetricsService $metrics, Carbon $today, Carbon $now): array
    {
        $legacyAttendanceDays = (int) $request->query('attendance_range', 7);
        $attendanceDays = in_array($legacyAttendanceDays, [7, 14, 30], true) ? $legacyAttendanceDays : 7;
        $attendanceToday = $now->copy()->setTimezone(Attendance::DISPLAY_TIMEZONE)->startOfDay();
        $attendanceDates = $request->only(['attendance_from', 'attendance_to']);
        $attendanceDateErrors = Validator::make($attendanceDates, $attendanceDates === [] ? [] : [
            'attendance_from' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:'.$attendanceToday->toDateString()],
            'attendance_to' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:'.$attendanceToday->toDateString(), 'after_or_equal:attendance_from'],
        ], [
            'attendance_to.after_or_equal' => 'End date must be on or after the start date.',
        ], [
            'attendance_from' => 'start date',
            'attendance_to' => 'end date',
        ])->errors();
        $hasCustomAttendanceRange = $attendanceDates !== [] && $attendanceDateErrors->isEmpty();
        $attendanceChartStart = $hasCustomAttendanceRange
            ? Carbon::parse($attendanceDates['attendance_from'], Attendance::DISPLAY_TIMEZONE)
            : $attendanceToday->copy()->subDays($attendanceDays - 1);
        $attendanceChartEnd = $hasCustomAttendanceRange
            ? Carbon::parse($attendanceDates['attendance_to'], Attendance::DISPLAY_TIMEZONE)
            : $attendanceToday;
        $attendanceDayCount = (int) $attendanceChartStart->diffInDays($attendanceChartEnd) + 1;
        $attendanceDaysPerPoint = $attendanceDayCount <= 31 ? 1 : 7 * (int) ceil($attendanceDayCount / (31 * 7));
        $attendanceChart = $this->attendanceChart($attendanceChartStart, $attendanceChartEnd, $now, $attendanceDayCount, $attendanceDaysPerPoint);
        $revenueMonths = in_array((int) $request->query('revenue_range', 6), [6, 12], true) ? (int) $request->query('revenue_range', 6) : 6;
        $revenueChartStart = $now->copy()->startOfMonth()->subMonths($revenueMonths - 1);
        $paymentsByDay = Payment::query()
            ->selectRaw('DATE(payment_date) as payment_day, SUM(amount) as total')
            ->where('payment_date', '>=', $revenueChartStart)
            ->where('payment_date', '<=', $now)
            ->groupByRaw('DATE(payment_date)')
            ->get();
        $paymentsByMonth = [];
        foreach ($paymentsByDay as $paymentDay) {
            $monthKey = substr($paymentDay->payment_day, 0, 7);
            $paymentsByMonth[$monthKey] = ($paymentsByMonth[$monthKey] ?? 0) + (float) $paymentDay->total;
        }

        $grossRevenue = $paymentsByMonth[$now->format('Y-m')] ?? 0;
        $revenueChart = collect(range(0, $revenueMonths - 1))
            ->map(function (int $monthsAgo) use ($revenueChartStart, $paymentsByMonth): array {
                $monthStart = $revenueChartStart->copy()->addMonths($monthsAgo);
                $monthKey = $monthStart->format('Y-m');

                return [
                    'label' => $monthStart->format('M'),
                    'period' => $monthStart->format('F Y'),
                    'value' => (float) ($paymentsByMonth[$monthKey] ?? 0),
                ];
            })
            ->all();

        return [
            'totalMembers' => Member::query()->count(),
            'activeMemberships' => $metrics->activeMemberships($today)->count(),
            'attendance' => $metrics->attendanceSummary($today, $now),
            'expiringMembershipCount' => $metrics->expiringMemberships($today, $today->copy()->addDays(7))->distinct()->count('member_id'),
            'pendingRequestCount' => MembershipRequest::query()->where('request_status', 'Pending')->count(),
            'grossRevenue' => $grossRevenue,
            'attendanceChart' => $attendanceChart,
            'attendanceDays' => $attendanceDays,
            'attendanceToday' => $attendanceToday,
            'attendanceChartStart' => $attendanceChartStart,
            'attendanceChartEnd' => $attendanceChartEnd,
            'attendanceDaysPerPoint' => $attendanceDaysPerPoint,
            'attendanceDates' => $attendanceDates,
            'attendanceDateErrors' => $attendanceDateErrors,
            'hasCustomAttendanceRange' => $hasCustomAttendanceRange,
            'revenueChart' => $revenueChart,
            'revenueMonths' => $revenueMonths,
        ];
    }

    private function attendanceChart(Carbon $start, Carbon $end, Carbon $now, int $dayCount, int $daysPerPoint): array
    {
        $checkIns = Attendance::query()
            ->select('member_id', 'check_in_at')
            ->where('check_in_at', '>=', $start->copy()->setTimezone($now->timezone))
            ->where('check_in_at', '<', $end->copy()->addDay()->setTimezone($now->timezone))
            ->where('check_in_at', '<=', $now)
            ->orderBy('check_in_at')
            ->toBase()->cursor();

        $currentDate = null;
        $membersOnDate = [];
        $countsByPoint = [];
        foreach ($checkIns as $checkIn) {
            $date = Carbon::parse($checkIn->check_in_at, $now->timezone)->setTimezone($start->timezone);
            $dateKey = $date->toDateString();
            if ($dateKey !== $currentDate) {
                $currentDate = $dateKey;
                $membersOnDate = [];
                $point = intdiv((int) $start->diffInDays($date->startOfDay()), $daysPerPoint);
            }
            if (! isset($membersOnDate[$checkIn->member_id])) {
                $membersOnDate[$checkIn->member_id] = true;
                $countsByPoint[$point] = ($countsByPoint[$point] ?? 0) + 1;
            }
        }

        $points = [];
        for ($offset = 0; $offset < $dayCount; $offset += $daysPerPoint) {
            $pointStart = $start->copy()->addDays($offset);
            $pointEnd = $pointStart->copy()->addDays(min($daysPerPoint, $dayCount - $offset) - 1);
            $points[] = [
                'label' => $pointStart->format('D'),
                'period' => $pointStart->format('M j'),
                'detail' => $pointStart->isSameDay($pointEnd)
                    ? $pointStart->format('M j, Y')
                    : $pointStart->format('M j, Y').' to '.$pointEnd->format('M j, Y'),
                'value' => $countsByPoint[intdiv($offset, $daysPerPoint)] ?? 0,
            ];
        }

        return $points;
    }

    public function staff(
        Request $request,
        ClosureAnnouncementService $closureAnnouncementService,
        DashboardMetricsService $metrics,
    ): View {
        $today = today();
        $now = now();
        $overview = $this->operationsDashboardData($request, $metrics, $today, $now);

        return view('dashboards.staff', $overview + [
            'recentMembers' => Member::query()
                ->with('user')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(),
            'pendingRequests' => MembershipRequest::query()
                ->where('request_status', 'Pending')
                ->with('member')
                ->orderByDesc('requested_at')
                ->limit(8)
                ->get(),
            'relevantClosures' => $closureAnnouncementService->relevant()->limit(5)->get(),
            'recentAttendance' => Attendance::query()
                ->with('member')
                ->where('check_in_at', '>=', $today->copy()->startOfDay())
                ->where('check_in_at', '<', $today->copy()->addDay()->startOfDay())
                ->orderByDesc('check_in_at')
                ->limit(8)
                ->get(),
        ]);
    }

    public function member(
        Request $request,
        ClosureAnnouncementService $closureAnnouncementService,
        DashboardMetricsService $metrics,
        AttendanceService $attendanceService,
        GymHoursService $gymHours,
    ): View {
        $member = Member::query()->where('user_id', $request->user()->user_id)->first();
        $now = now();
        $today = $now->copy()->startOfDay();
        $localDayStart = $now->copy()->setTimezone(Attendance::DISPLAY_TIMEZONE)->startOfDay();
        $currentAttendanceYear = $localDayStart->year;
        $attendanceYear = max($currentAttendanceYear - 5, min($currentAttendanceYear, $request->integer('attendance_year', $currentAttendanceYear)));

        $membership = null;
        $coverageEnd = null;
        $attendanceCount = 0;
        $recentAttendance = collect();
        $calendar = null;
        $closures = collect();
        $hoursToday = null;

        if ($member !== null) {
            $coverageTerms = $metrics->coverageTerms(collect([$member->member_id]), $today)->get();
            $membership = $coverageTerms->filter(fn (Membership $term): bool => $term->start_date->lte($today))
                ->sortByDesc('end_date')
                ->first()
                ?? $coverageTerms->first()
                ?? $member->memberships()->orderByDesc('end_date')->orderByDesc('membership_id')->first();

            if ($membership !== null) {
                $coverageEnd = $metrics->coverageEnd($membership, $coverageTerms);
            }

            $attendance = $member->attendances()->where('check_in_at', '<=', $now);
            $recentAttendance = (clone $attendance)->orderByDesc('check_in_at')->orderByDesc('attendance_id')->limit(3)->get();
            $attendanceCount = $attendance->where('check_in_at', '>=', $localDayStart->copy()->subDays(29)->setTimezone($now->timezone))->count();
            $calendar = $this->memberAttendanceCalendar($member, $attendanceYear, $now);
            $closuresTodayAndLater = $closureAnnouncementService->relevant($localDayStart->copy()->setTimezone($now->timezone))->get();
            $hoursToday = $gymHours->today($now, $closuresTodayAndLater);
            $closures = $closuresTodayAndLater->filter(fn ($closure): bool => $closure->end_datetime->gt($now))->take(5);
        }

        return view('dashboards.member', [
            'member' => $member,
            'today' => $localDayStart,
            'membership' => $membership,
            'coverageEnd' => $coverageEnd,
            'gymHours' => $hoursToday,
            'attendanceCount' => $attendanceCount,
            'currentOccupancy' => $attendanceService->currentOccupancy(),
            'recentAttendance' => $recentAttendance,
            'attendanceYear' => $attendanceYear,
            'currentAttendanceYear' => $currentAttendanceYear,
            'calendar' => $calendar,
            'relevantClosures' => $closures,
        ]);
    }

    private function memberAttendanceCalendar(Member $member, int $year, Carbon $now): array
    {
        $yearStart = Carbon::create($year, 1, 1, 0, 0, 0, Attendance::DISPLAY_TIMEZONE);
        $nextYear = $yearStart->copy()->addYear();
        $calendarStart = $yearStart->copy()->startOfWeek(Carbon::MONDAY);
        $calendarEnd = $nextYear->copy()->subDay()->endOfWeek(Carbon::SUNDAY)->startOfDay();
        $dayCount = (int) $calendarStart->diffInDays($calendarEnd) + 1;
        $sessions = $member->attendances()
            ->where('check_in_at', '<', $nextYear->copy()->setTimezone($now->timezone))
            ->where('check_out_at', '>', $yearStart->copy()->setTimezone($now->timezone))
            ->where('check_out_at', '<=', $now)
            ->orderBy('check_in_at')
            ->get(['check_in_at', 'check_out_at']);

        $secondsByDay = [];
        $countedThrough = $yearStart;
        foreach ($sessions as $session) {
            // Count overlapping records only once, including sessions that began before this year.
            $start = $session->check_in_at->setTimezone(Attendance::DISPLAY_TIMEZONE)->max($countedThrough);
            $end = $session->check_out_at->setTimezone(Attendance::DISPLAY_TIMEZONE)->min($nextYear);

            while ($start->lt($end)) {
                $date = $start->toDateString();
                $segmentEnd = $start->copy()->startOfDay()->addDay()->min($end);
                $secondsByDay[$date] = ($secondsByDay[$date] ?? 0) + ($segmentEnd->timestamp - $start->timestamp);
                $countedThrough = $start = $segmentEnd;
            }
        }

        $days = [];
        for ($offset = 0; $offset < $dayCount; $offset++) {
            $date = $calendarStart->copy()->addDays($offset);
            $days[] = [
                'date' => $date,
                'seconds' => $secondsByDay[$date->toDateString()] ?? 0,
                'outside' => $date->year !== $year,
            ];
        }

        $months = [];
        for ($month = 1; $month <= 12; $month++) {
            $date = $yearStart->copy()->month($month);
            $months[] = ['label' => $date->format('M'), 'week' => intdiv((int) $calendarStart->diffInDays($date), 7) + 1];
        }

        return [
            'days' => $days,
            'months' => $months,
            'weekCount' => intdiv($dayCount, 7),
            'activeDays' => count($secondsByDay),
            'totalSeconds' => array_sum($secondsByDay),
        ];
    }
}
