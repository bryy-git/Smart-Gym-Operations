<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Services\AttendanceService;
use App\Services\GymHoursService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CloseExpiredAttendanceSessions extends Command
{
    protected $signature = 'attendance:auto-close';

    protected $description = 'Close open attendance sessions at the applicable gym closing time.';

    public function handle(GymHoursService $gymHours, AttendanceService $attendanceService): int
    {
        $schedules = $gymHours->weeklySchedules();
        $now = now();
        $closedCount = 0;

        Attendance::query()
            ->whereNull('check_out_at')
            ->where('check_in_at', '<=', $now)
            ->orderBy('attendance_id')
            ->chunkById(200, function (Collection $attendances) use ($gymHours, $attendanceService, $schedules, $now, &$closedCount): void {
                $closedCount += DB::transaction(function () use ($attendances, $gymHours, $attendanceService, $schedules, $now): int {
                    $closed = 0;
                    foreach ($attendances as $attendance) {
                        $closingAt = $gymHours->attendanceClosingTime($attendance->check_in_at, $schedules);
                        if ($closingAt === null || $closingAt->greaterThan($now)) {
                            continue;
                        }

                        $closed += Attendance::query()
                            ->whereKey($attendance->attendance_id)
                            ->where('check_in_at', $attendance->getRawOriginal('check_in_at'))
                            ->whereNull('check_out_at')
                            ->update([
                                'check_out_at' => $closingAt->utc(),
                                'updated_at' => now(),
                            ]);
                    }

                    if ($closed > 0) {
                        $attendanceService->advanceLiveRevision();
                    }

                    return $closed;
                }, 3);
            }, 'attendance_id');

        $this->info("Closed {$closedCount} attendance session(s).");

        return self::SUCCESS;
    }
}
