<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Services\AttendanceService;
use App\Services\OccupancyAnalyticsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class OccupancyAnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $role = strtolower($request->user()->role);

        return view('occupancy.index', [
            'layout' => $role === 'member' ? 'layouts.account' : 'layouts.'.$role,
            'routePrefix' => $role,
        ]);
    }

    public function live(
        Request $request,
        OccupancyAnalyticsService $analytics,
        AttendanceService $attendance,
    ): JsonResponse|Response {
        $now = now(Attendance::DISPLAY_TIMEZONE);
        $includeTrend = $request->boolean('trend');
        $headers = ['Cache-Control' => 'private, no-store'];

        if (! $includeTrend && $request->headers->has('X-Occupancy-Revision')) {
            $revision = $attendance->liveRevision($now);
            $headers['X-Occupancy-Revision'] = $revision;
            $headers['X-Occupancy-Checked-At'] = $now->toIso8601String();

            if ($request->header('X-Occupancy-Revision') === $revision) {
                return response()->noContent(204, $headers);
            }
        }

        return response()->json($analytics->live($now, $includeTrend), 200, $headers);
    }

    public function history(Request $request, OccupancyAnalyticsService $analytics): JsonResponse
    {
        $validated = $request->validate(['days' => ['sometimes', 'integer', Rule::in([7, 30, 90])]]);
        $days = (int) ($validated['days'] ?? 30);
        $today = now(Attendance::DISPLAY_TIMEZONE)->startOfDay();
        $history = Cache::store(config('cache.occupancy_store'))
            ->remember('occupancy.analytics.history.'.$today->toDateString().'.'.$days, 45,
                fn (): array => $analytics->history($today, $days));

        return response()->json($history)->header('Cache-Control', 'private, no-store');
    }
}
