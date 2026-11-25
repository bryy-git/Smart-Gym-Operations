<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipRequest;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\ClosureAnnouncementService;
use App\Services\EquipmentAlertService;
use App\Services\DashboardMetricsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function admin(Request $request, EquipmentAlertService $equipmentAlertService, DashboardMetricsService $metrics): View
    {
        $today = today();
        $now = now();
        $attendance = $metrics->attendanceSummary($today, $now);
        $equipmentAlertCount = $equipmentAlertService->alerts()->count();
        $expiringMembershipCount = $metrics->expiringMemberships($today, $today->copy()->addDays(7))->distinct()->count('member_id');
        $pendingRefundCount = Refund::query()->where('refund_status', 'Pending')->count();
        $pendingRequestCount = MembershipRequest::query()->where('request_status', 'Pending')->count();

        $legacyAttendanceDays = (int) $request->query('attendance_range', 7);
        $attendanceDays = in_array($legacyAttendanceDays, [7, 14, 30], true) ? $legacyAttendanceDays : 7;
        $attendanceDates = $request->only(['attendance_from', 'attendance_to']);
        $attendanceDateErrors = Validator::make($attendanceDates, $attendanceDates === [] ? [] : [
            'attendance_from' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:'.$today->toDateString()],
            'attendance_to' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:'.$today->toDateString(), 'after_or_equal:attendance_from'],
        ], [
            'attendance_to.after_or_equal' => 'End date must be on or after the start date.',
        ], [
            'attendance_from' => 'start date',
            'attendance_to' => 'end date',
        ])->errors();
        $hasCustomAttendanceRange = $attendanceDates !== [] && $attendanceDateErrors->isEmpty();
        $attendanceChartStart = $hasCustomAttendanceRange
            ? Carbon::parse($attendanceDates['attendance_from'])
            : $today->copy()->subDays($attendanceDays - 1);
        $attendanceChartEnd = $hasCustomAttendanceRange ? Carbon::parse($attendanceDates['attendance_to']) : $today;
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
        $approvedRefunds = Refund::query()
            ->where('refund_status', 'Approved')
            ->whereBetween('reviewed_at', [$now->copy()->startOfMonth(), $now])
            ->sum('approved_amount');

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

        return view('dashboards.admin', [
            'totalMembers' => Member::query()->count(),
            'activeMemberships' => $metrics->activeMemberships($today)->count(),
            'attendance' => $attendance,
            'equipmentAlertCount' => $equipmentAlertCount,
            'expiringMembershipCount' => $expiringMembershipCount,
            'pendingRefundCount' => $pendingRefundCount,
            'pendingRequestCount' => $pendingRequestCount,
            'activities' => ActivityLog::query()
                ->with('user')
                ->orderByDesc('created_at')
                ->orderByDesc('activity_id')
                ->limit(8)
                ->get(),
            'unreadNotificationCount' => Notification::query()
                ->where('user_id', request()->user()->user_id)
                ->where('is_read', false)
                ->count(),
            'grossRevenue' => $grossRevenue,
            'approvedRefunds' => $approvedRefunds,
            'netRevenue' => round((float) $grossRevenue - (float) $approvedRefunds, 2),
            'attendanceChart' => $attendanceChart,
            'attendanceDays' => $attendanceDays,
            'attendanceChartStart' => $attendanceChartStart,
            'attendanceChartEnd' => $attendanceChartEnd,
            'attendanceDaysPerPoint' => $attendanceDaysPerPoint,
            'attendanceDates' => $attendanceDates,
            'attendanceDateErrors' => $attendanceDateErrors,
            'hasCustomAttendanceRange' => $hasCustomAttendanceRange,
            'revenueChart' => $revenueChart,
            'revenueMonths' => $revenueMonths,
        ]);
    }

    private function attendanceChart(Carbon $start, Carbon $end, Carbon $now, int $dayCount, int $daysPerPoint): array
    {
        $countsByDate = Attendance::query()
            ->selectRaw('DATE(check_in_at) as chart_date, COUNT(*) as total')
            ->where('check_in_at', '>=', $start)
            ->where('check_in_at', '<', $end->copy()->addDay())
            ->where('check_in_at', '<=', $now)
            ->groupByRaw('DATE(check_in_at)')
            ->pluck('total', 'chart_date');

        $countsByPoint = [];
        foreach ($countsByDate as $date => $count) {
            $point = intdiv((int) $start->diffInDays(Carbon::parse($date)), $daysPerPoint);
            $countsByPoint[$point] = ($countsByPoint[$point] ?? 0) + (int) $count;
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
        EquipmentAlertService $equipmentAlertService,
        ClosureAnnouncementService $closureAnnouncementService,
        DashboardMetricsService $metrics,
    ): View {
        $today = today();
        $now = now();
        $attendance = $metrics->attendanceSummary($today, $now);
        $equipmentAlertCount = $equipmentAlertService->alerts()->count();
        $equipmentAlerts = $equipmentAlertService->alerts()
            ->with(['maintenanceRecords' => function (HasMany $query): void {
                $query->whereIn('maintenance_status', ['Reported', 'In Progress'])
                    ->orderByDesc('reported_at');
            }])
            ->orderBy('equipment_name')
            ->limit(8)
            ->get();

        return view('dashboards.staff', [
            'attendance' => $attendance,
            'activeMembers' => Member::query()->where('member_status', 'Active')->count(),
            'inactiveMembers' => Member::query()->where('member_status', 'Inactive')->count(),
            'recentMembers' => Member::query()
                ->with('user')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(),
            'pendingRequestCount' => MembershipRequest::query()
                ->where('request_status', 'Pending')
                ->count(),
            'pendingRequests' => MembershipRequest::query()
                ->where('request_status', 'Pending')
                ->with('member')
                ->orderByDesc('requested_at')
                ->limit(8)
                ->get(),
            'equipmentAlertCount' => $equipmentAlertCount,
            'equipmentAlerts' => $equipmentAlerts,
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
    ): View {
        $member = Member::query()->where('user_id', $request->user()->user_id)->first();
        $now = now();
        $today = $now->copy()->startOfDay();
        $attendanceYear = max($today->year - 5, min($today->year, $request->integer('attendance_year', $today->year)));

        $membership = null;
        $coverageEnd = null;
        $openAttendance = null;
        $attendanceCount = 0;
        $recentAttendance = collect();
        $calendar = null;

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
            $recentAttendance = (clone $attendance)->orderByDesc('check_in_at')->orderByDesc('attendance_id')->limit(5)->get();
            $openAttendance = (clone $attendance)->whereNull('check_out_at')->orderByDesc('check_in_at')->orderByDesc('attendance_id')->first();
            $attendanceCount = $attendance->where('check_in_at', '>=', $today->copy()->subDays(29))->count();
            $calendar = $this->memberAttendanceCalendar($member, $attendanceYear, $now);
        }

        return view('dashboards.member', [
            'member' => $member,
            'today' => $today,
            'membership' => $membership,
            'coverageEnd' => $coverageEnd,
            'openAttendance' => $openAttendance,
            'attendanceCount' => $attendanceCount,
            'recentAttendance' => $recentAttendance,
            'attendanceYear' => $attendanceYear,
            'calendar' => $calendar,
            'relevantClosures' => $member === null ? collect() : $closureAnnouncementService->relevant()->limit(5)->get(),
        ]);
    }

    private function memberAttendanceCalendar(Member $member, int $year, Carbon $now): array
    {
        $yearStart = Carbon::create($year, 1, 1)->startOfDay();
        $nextYear = $yearStart->copy()->addYear();
        $calendarStart = $yearStart->copy()->startOfWeek(Carbon::MONDAY);
        $calendarEnd = $nextYear->copy()->subDay()->endOfWeek(Carbon::SUNDAY)->startOfDay();
        $dayCount = (int) $calendarStart->diffInDays($calendarEnd) + 1;
        $checkIns = $member->attendances()
            ->selectRaw('DATE(check_in_at) as attendance_day, COUNT(*) as total')
            ->where('check_in_at', '>=', $yearStart)
            ->where('check_in_at', '<', $nextYear)
            ->where('check_in_at', '<=', $now)
            ->groupByRaw('DATE(check_in_at)')
            ->pluck('total', 'attendance_day');

        $days = [];
        for ($offset = 0; $offset < $dayCount; $offset++) {
            $date = $calendarStart->copy()->addDays($offset);
            $days[] = [
                'date' => $date,
                'count' => (int) $checkIns->get($date->toDateString(), 0),
                'outside' => $date->year !== $year,
            ];
        }

        $months = [];
        for ($month = 1; $month <= 12; $month++) {
            $date = Carbon::create($year, $month, 1)->startOfDay();
            $months[] = ['label' => $date->format('M'), 'week' => intdiv((int) $calendarStart->diffInDays($date), 7) + 1];
        }

        return ['days' => $days, 'months' => $months, 'weekCount' => intdiv($dayCount, 7), 'hasVisits' => $checkIns->isNotEmpty()];
    }
}
