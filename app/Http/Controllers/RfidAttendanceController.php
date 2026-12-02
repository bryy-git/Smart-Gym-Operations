<?php

namespace App\Http\Controllers;

use App\Exceptions\ExpiredMembershipException;
use App\Models\Member;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RfidAttendanceController extends Controller
{
    private function deviceIsAuthorized(Request $request): bool
    {
        $token = config('rfid.device_token');

        return is_string($token) && $token !== '' && hash_equals($token, $request->bearerToken() ?? '');
    }

    public function health(Request $request): JsonResponse
    {
        if (! $this->deviceIsAuthorized($request)) {
            return response()->json(['message' => 'RFID device authorization failed.'], 401);
        }

        DB::connection()->getPdo();

        return response()->json(['ready' => true])->header('Cache-Control', 'no-store');
    }

    public function __invoke(Request $request, AttendanceService $attendanceService): JsonResponse
    {
        if (! $this->deviceIsAuthorized($request)) {
            return response()->json(['message' => 'RFID device authorization failed.'], 401);
        }

        try {
            $scan = $request->validate([
                'uid' => ['required', 'string', 'regex:/\A(?:[A-F0-9]{8}|[A-F0-9]{14}|[A-F0-9]{20})\z/'],
                'reader' => ['required', 'in:ENTRY,EXIT'],
            ]);

            return DB::transaction(function () use ($scan, $attendanceService): JsonResponse {
                $member = Member::query()->where('rfid_uid', $scan['uid'])->lockForUpdate()->first();
                if ($member === null) {
                    return response()->json(['message' => 'RFID card is unregistered.'], 404)
                        ->header('X-RFID-Result', 'card_not_registered');
                }

                if ($scan['reader'] === 'ENTRY') {
                    $attendance = $attendanceService->checkIn($member, 'RFID');

                    $firstWord = Str::before(Str::squish($member->first_name), ' ');
                    $displayName = strtoupper(preg_replace('/[^A-Za-z\-\x27]/', '', Str::ascii($firstWord)));

                    return response()->json(['message' => 'Checked in.', 'attendance_id' => $attendance->getKey()])
                        ->header('X-RFID-Welcome-Name', substr($displayName, 0, 15));
                }

                $openVisit = $member->attendances()->whereNull('check_out_at')->first();
                if ($openVisit === null) {
                    return response()->json(['message' => 'This member has no open attendance session.'], 422);
                }

                $attendance = $attendanceService->checkOut($openVisit);

                return response()->json(['message' => 'Checked out.', 'attendance_id' => $attendance->getKey()]);
            }, 3);
        } catch (ExpiredMembershipException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422)
                ->header('X-RFID-Result', 'membership_expired');
        } catch (ValidationException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }
}
