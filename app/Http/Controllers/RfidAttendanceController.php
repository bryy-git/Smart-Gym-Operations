<?php

namespace App\Http\Controllers;

use App\Exceptions\DeactivatedAccountException;
use App\Exceptions\ExpiredMembershipException;
use App\Exceptions\NoActiveMembershipException;
use App\Models\Member;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\ClosureAnnouncementService;
use App\Services\GymHoursService;
use App\Services\RfidEnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RfidAttendanceController extends Controller
{
    private const GYM_DISPLAY_HEADER = 'X-RFID-Gym-Display';

    public function __construct(
        private readonly GymHoursService $gymHours,
        private readonly ClosureAnnouncementService $closures,
    ) {}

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

        return response()->json(['ready' => true])
            ->header('Cache-Control', 'no-store')
            ->header(self::GYM_DISPLAY_HEADER, $this->gymDisplay());
    }

    private function gymDisplay(): string
    {
        $now = now();
        $hours = $this->gymHours->today($now, $this->closures->relevant($now)->get());
        if ($hours['closesAt'] !== null) {
            return 'OPEN';
        }

        $opening = $hours['opensAt'];
        if ($opening === null) {
            return 'CHECK GYM|SCHEDULE';
        }

        $today = $hours['date'];
        $label = match (true) {
            $opening->isSameDay($today) => 'OPENS AT',
            $opening->isSameDay($today->copy()->addDay()) => 'TOMORROW',
            default => 'OPENS '.strtoupper($opening->format('M j')),
        };

        return $label.'|'.$opening->format('g:i A');
    }

    private function welcomeName(?string $firstName): string
    {
        $firstWord = Str::before(Str::squish($firstName ?? ''), ' ');
        return substr(strtoupper(preg_replace('/[^A-Za-z\-\x27]/', '', Str::ascii($firstWord))), 0, 15);
    }

    public function __invoke(
        Request $request,
        AttendanceService $attendanceService,
        RfidEnrollmentService $enrollments,
    ): JsonResponse {
        if (! $this->deviceIsAuthorized($request)) {
            return response()->json(['message' => 'RFID device authorization failed.'], 401);
        }

        $startedAt = hrtime(true);
        $gymDisplay = null;
        try {
            $scan = $request->validate([
                'uid' => ['required', 'string', 'regex:/\A(?:[A-F0-9]{8}|[A-F0-9]{14}|[A-F0-9]{20})\z/'],
                'reader' => ['required', 'in:ENTRY,EXIT'],
            ]);

            $gymDisplay = $scan['reader'] === 'ENTRY' ? $this->gymDisplay() : null;
            // checkIn/checkOut already use their own member-locked
            // transactions. Avoid wrapping the whole RFID decision in a
            // second transaction, which can hold locks and trigger retries.
            $response = (function () use ($scan, $attendanceService, $enrollments, $gymDisplay): JsonResponse {
                // The attendance service owns the member row lock for check-in
                // and check-out. Avoid holding a redundant lock here while
                // doing the rest of the RFID decision flow.
                $member = Member::query()->where('rfid_uid', $scan['uid'])->first();
                $teamAccount = User::query()->where('rfid_uid', $scan['uid'])->first();
                if ($member === null && $teamAccount === null && $enrollments->capture($scan['uid'])) {
                    return response()->json(['message' => 'Card captured for registration.'], 202)
                        ->header('X-RFID-Result', 'enrollment_captured');
                }
                if ($teamAccount !== null && $member !== null) {
                    return response()->json(['message' => 'RFID card has conflicting assignments.'], 409);
                }
                if ($teamAccount !== null && in_array($teamAccount->role, ['Admin', 'Staff'], true)) {
                    if ($teamAccount->account_status !== 'Active') {
                        return response()->json(['message' => 'This account is deactivated.'], 403)
                            ->header('X-RFID-Result', 'account_deactivated');
                    }

                    return response()->json(['message' => $teamAccount->role.' access granted.'])
                        ->header('X-RFID-Welcome-Name', $this->welcomeName($teamAccount->first_name));
                }
                if ($member === null) {
                    return response()->json(['message' => 'RFID card is unregistered.'], 404)
                        ->header('X-RFID-Result', 'card_not_registered');
                }

                if ($scan['reader'] === 'ENTRY') {
                    if ($gymDisplay !== 'OPEN') {
                        $attendanceService->ensureActiveAccount($member);

                        return response()->json(['message' => 'The gym is closed.'], 403)
                            ->header('X-RFID-Result', 'gym_closed');
                    }

                    $attendance = $attendanceService->checkIn($member, 'RFID');
                    $membership = $member->activeMemberships()->orderByDesc('end_date')->first();
                    $response = response()->json(['message' => 'Checked in.', 'attendance_id' => $attendance->getKey()])
                        ->header('X-RFID-Welcome-Name', $this->welcomeName($member->first_name));
                    if ($membership !== null) {
                        $response->header('X-RFID-Days-Left', (string) today()->diffInDays($membership->end_date, false));
                    }

                    return $response;
                }

                $openVisit = $member->attendances()->whereNull('check_out_at')->first();
                if ($openVisit === null) {
                    return response()->json(['message' => 'This member has no open attendance session.'], 422);
                }

                $attendance = $attendanceService->checkOut($openVisit);

                return response()->json(['message' => 'Checked out.', 'attendance_id' => $attendance->getKey()])
                    ->header('X-RFID-Welcome-Name', $this->welcomeName($member->first_name));
            })();
        } catch (DeactivatedAccountException $exception) {
            $response = response()->json(['message' => $exception->getMessage()], 422)
                ->header('X-RFID-Result', 'account_deactivated');
        } catch (ExpiredMembershipException $exception) {
            $response = response()->json(['message' => $exception->getMessage()], 422)
                ->header('X-RFID-Result', 'membership_expired');
            $expiredMember = isset($scan['uid'])
                ? Member::query()->where('rfid_uid', $scan['uid'])->first()
                : null;
            $expiredMembership = $expiredMember?->membershipsByRenewalPriority()->first();
            if ($expiredMembership?->end_date !== null) {
                $response->header('X-RFID-Expiry', $expiredMembership->end_date->format('M d'));
            }
        } catch (NoActiveMembershipException $exception) {
            $response = response()->json(['message' => $exception->getMessage()], 422)
                ->header('X-RFID-Result', 'no_active_membership');
        } catch (ValidationException $exception) {
            $response = response()->json(['message' => $exception->getMessage()], 422);
        }

        if ($gymDisplay !== null) {
            $response->header(self::GYM_DISPLAY_HEADER, $gymDisplay);
        }

        return $response->header('X-RFID-Server-Ms', (string) round((hrtime(true) - $startedAt) / 1_000_000));
    }
}
