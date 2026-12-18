<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Member;
use App\Models\SystemSetting;
use App\Models\WalkInVisitor;
use App\Models\Payment;
use App\Services\AttendanceService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function index(Request $request, AttendanceService $attendanceService): View|Response|JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:190'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'status' => ['nullable', Rule::in(['open', 'closed'])],
            'source' => ['nullable', Rule::in(['Staff-assisted', 'Member self-service', 'RFID'])],
        ]);
        $routePrefix = $this->routePrefix($request);
        $refresh = $request->headers->has('X-Attendance-Revision');
        $recordsOnly = ! $refresh && $request->header('X-Attendance-Records') === '1';
        $now = now();
        $revision = $recordsOnly ? null : $attendanceService->liveRevision($now);

        if ($refresh && $request->header('X-Attendance-Revision') === $revision) {
            return response()->noContent(204, ['Cache-Control' => 'private, no-store']);
        }

        $attendances = Attendance::query()
            ->with(['member.user', 'walkIn'])
            ->when(
                ! empty($validated['search']),
                function (Builder $query) use ($validated): void {
                    $pattern = '%'.mb_strtolower($validated['search']).'%';
                    $query->whereHas('member', function (Builder $members) use ($pattern): void {
                        $members
                            ->whereRaw('LOWER(first_name) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(last_name) LIKE ?', [$pattern])
                            ->orWhereHas('user', fn (Builder $users): Builder => $users->whereRaw('LOWER(email) LIKE ?', [$pattern]));
                    });
                },
            )
            ->when(
                ! empty($validated['date_from']),
                fn (Builder $query): Builder => $query->where('check_in_at', '>=',
                    Carbon::parse($validated['date_from'], Attendance::DISPLAY_TIMEZONE)->startOfDay()->utc()),
            )
            ->when(
                ! empty($validated['date_to']),
                fn (Builder $query): Builder => $query->where('check_in_at', '<',
                    Carbon::parse($validated['date_to'], Attendance::DISPLAY_TIMEZONE)->addDay()->startOfDay()->utc()),
            )
            ->when(
                ($validated['status'] ?? '') === 'open',
                fn (Builder $query): Builder => $query->whereNull('check_out_at'),
            )
            ->when(
                ($validated['status'] ?? '') === 'closed',
                fn (Builder $query): Builder => $query->whereNotNull('check_out_at'),
            )
            ->when(
                ! empty($validated['source']),
                fn (Builder $query): Builder => $query->where('attendance_source', $validated['source']),
            )
            ->orderByDesc('check_in_at')
            ->orderByDesc('attendance_id')
            ->paginate(15)
            ->appends($request->query());

        $records = [
            'routePrefix' => $routePrefix,
            'attendances' => $attendances,
            'hasFilters' => count(array_filter($validated)) > 0,
        ];

        if ($recordsOnly) {
            return response()->view('attendance.records', $records)->header('Cache-Control', 'no-store');
        }

        $occupancy = $attendanceService->occupancy($now);

        if ($refresh) {
            return response()->json([
                'revision' => $revision,
                'occupancy' => $occupancy,
                'records' => view('attendance.records', $records)->render(),
            ])->header('Cache-Control', 'private, no-store');
        }

        $maximumCapacity = SystemSetting::query()
            ->where('setting_key', AttendanceService::MAXIMUM_CAPACITY_SETTING)
            ->value('setting_value');

        return view('attendance.index', $records + [
            'filters' => $validated,
            'occupancy' => $occupancy,
            'maximumCapacity' => $maximumCapacity,
            'revision' => $revision,
            'memberSessionCount' => Attendance::whereNotNull('member_id')->count(),
            'walkInSessionCount' => Attendance::whereNotNull('walk_in_id')->count(),
            'totalSessionCount' => Attendance::count(),
        ]);
    }

    public function create(): View
    {
        $members = Member::query()
            ->with('user')
            ->where('member_status', 'Active')
            ->whereHas('user', fn (Builder $query): Builder => $query->where('account_status', 'Active'))
            ->whereHas('memberships', function (Builder $query): void {
                $query->where('membership_status', 'Active')
                    ->whereDate('start_date', '<=', today()->toDateString())
                    ->whereDate('end_date', '>=', today()->toDateString());
            })
            ->whereDoesntHave('attendances', fn (Builder $query): Builder => $query->whereNull('check_out_at'))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        return view('attendance.staff-check-in', [
            'members' => $members,
            'walkInFee' => SystemSetting::query()->where('setting_key', 'walk_in_fee')->value('setting_value') ?? '200.00',
            'routePrefix' => $this->routePrefix(request()),
        ]);
    }

    public function staffCheckIn(
        Request $request,
        AttendanceService $attendanceService,
    ): RedirectResponse {
        // Keep accepting the original member-only staff check-in form/API payload.
        if (! $request->exists('visitor_type') && $request->filled('member_id')) {
            $request->merge(['visitor_type' => 'member']);
        }

        $validated = $request->validate([
            'visitor_type' => ['required', Rule::in(['member', 'walk_in'])],
            'member_id' => ['nullable', 'required_if:visitor_type,member', 'integer', Rule::exists('members', 'member_id')],
            'first_name' => ['required_if:visitor_type,walk_in', 'nullable', 'string', 'max:100'],
            'last_name' => ['required_if:visitor_type,walk_in', 'nullable', 'string', 'max:100'],
            'address' => ['required_if:visitor_type,walk_in', 'nullable', 'string', 'max:500'],
            'amount' => ['required_if:visitor_type,walk_in', 'nullable', 'numeric', 'gt:0', 'max:99999999.99'],
            'payment_method' => ['required_if:visitor_type,walk_in', 'nullable', Rule::in(['Cash', 'GCash', 'Card', 'Other'])],
        ]);
        DB::transaction(function () use ($request, $validated, $attendanceService): void {
            if ($validated['visitor_type'] === 'walk_in') {
                $visitor = WalkInVisitor::create(collect($validated)->only(['first_name', 'last_name', 'address'])->all());
                $attendance = Attendance::create(['walk_in_id' => $visitor->walk_in_id, 'check_in_at' => now(), 'attendance_source' => 'Staff-assisted']);
                Payment::create(['walk_in_id' => $visitor->walk_in_id, 'amount' => $validated['amount'], 'payment_method' => $validated['payment_method'], 'payment_date' => now(), 'received_by' => $request->user()->user_id, 'notes' => 'Walk-in day pass']);
                ActivityLog::record($request, 'Walk-in checked in', 'Attendance', ActivityLog::details(['Visitor' => $validated['first_name'].' '.$validated['last_name'], 'Amount paid' => '₱'.number_format((float) $validated['amount'], 2)]), $attendance);
                return;
            }
            $member = Member::query()->findOrFail($validated['member_id']);
            $attendance = $attendanceService->checkIn($member, 'Staff-assisted');
            ActivityLog::record($request, 'Member checked in', 'Attendance', ActivityLog::details(['Member' => trim($member->first_name.' '.$member->last_name), 'Checked in at' => ActivityLog::localTimestamp($attendance->check_in_at), 'Method' => $attendance->attendance_source]), $attendance);
        });

        return redirect()
            ->route($this->routePrefix($request).'attendance.index')
            ->with('success', ($validated['visitor_type'] === 'walk_in' ? 'Walk-in checked in and payment recorded.' : 'Member checked in successfully.'));
    }

    public function staffCheckOut(
        Request $request,
        Attendance $attendance,
        AttendanceService $attendanceService,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $attendance, $attendanceService): void {
            $checkedOut = $attendance->walk_in_id
                ? tap($attendance, function (Attendance $record): void { $record->update(['check_out_at' => now()->greaterThan($record->check_in_at) ? now() : $record->check_in_at->copy()->addSecond()]); })
                : $attendanceService->checkOut($attendance);
            $member = $checkedOut->member;
            ActivityLog::record($request, 'Member checked out', 'Attendance', ActivityLog::details([
                'Member' => $member ? trim($member->first_name.' '.$member->last_name) : trim($checkedOut->walkIn->first_name.' '.$checkedOut->walkIn->last_name),
                'Checked out at' => ActivityLog::localTimestamp($checkedOut->check_out_at),
            ]), $checkedOut);
        });

        return redirect()
            ->route($this->routePrefix($request).'attendance.index')
            ->with('success', 'Member checked out successfully.');
    }

    public function memberIndex(Request $request): View
    {
        $member = Member::query()
            ->where('user_id', $request->user()->user_id)
            ->with('user')
            ->firstOrFail();
        $attendances = $member->attendances()
            ->orderByDesc('check_in_at')
            ->orderByDesc('attendance_id')
            ->paginate(15);
        $openAttendance = $member->attendances()
            ->whereNull('check_out_at')
            ->orderByDesc('check_in_at')
            ->first();
        $hasValidMembership = $member->member_status === 'Active'
            && $member->user?->account_status === 'Active'
            && $member->memberships()
                ->where('membership_status', 'Active')
                ->whereDate('start_date', '<=', today()->toDateString())
                ->whereDate('end_date', '>=', today()->toDateString())
                ->exists();

        return view('attendance.member-index', [
            'attendances' => $attendances,
            'openAttendance' => $openAttendance,
            'hasValidMembership' => $hasValidMembership,
        ]);
    }

    public function memberCheckIn(
        Request $request,
        AttendanceService $attendanceService,
    ): RedirectResponse {
        $member = Member::query()
            ->where('user_id', $request->user()->user_id)
            ->firstOrFail();
        DB::transaction(function () use ($request, $member, $attendanceService): void {
            $attendance = $attendanceService->checkIn($member, 'Member self-service');
            ActivityLog::record($request, 'Checked in', 'Attendance', ActivityLog::details([
                'Checked in at' => ActivityLog::localTimestamp($attendance->check_in_at),
                'Method' => $attendance->attendance_source,
            ]), $attendance);
        });

        return redirect()
            ->route('member.attendance.index')
            ->with('success', 'You are checked in.');
    }

    public function memberCheckOut(
        Request $request,
        Attendance $attendance,
        AttendanceService $attendanceService,
    ): RedirectResponse {
        $memberId = Member::query()
            ->where('user_id', $request->user()->user_id)
            ->value('member_id');
        abort_if($memberId === null || (int) $attendance->member_id !== (int) $memberId, 404);
        DB::transaction(function () use ($request, $attendance, $attendanceService): void {
            $checkedOut = $attendanceService->checkOut($attendance);
            ActivityLog::record($request, 'Checked out', 'Attendance', 'Checked out at '.ActivityLog::localTimestamp($checkedOut->check_out_at).'.', $checkedOut);
        });

        return redirect()
            ->route('member.attendance.index')
            ->with('success', 'You are checked out.');
    }

    public function occupancy(AttendanceService $attendanceService): JsonResponse
    {
        return response()->json($attendanceService->occupancy());
    }

    public function memberOccupancy(AttendanceService $attendanceService): JsonResponse
    {
        return response()->json(['occupancy' => $attendanceService->currentOccupancy()])
            ->header('Cache-Control', 'private, no-store');
    }

    public function updateCapacity(
        Request $request,
        AttendanceService $attendanceService,
    ): RedirectResponse {
        $validated = $request->validate([
            'maximum_capacity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);
        DB::transaction(function () use ($request, $validated, $attendanceService): void {
            $attendanceService->setMaximumCapacity((int) $validated['maximum_capacity'], $request->user());
            ActivityLog::record($request, 'Maximum capacity updated', 'Attendance settings',
                'Maximum occupancy set to '.number_format((int) $validated['maximum_capacity']).' people.');
        });

        return redirect()
            ->route('admin.attendance.index')
            ->with('success', 'Maximum capacity updated.');
    }

    public function edit(Attendance $attendance): View
    {
        $attendance->load(['member.user', 'corrections.corrector']);

        return view('attendance.edit', [
            'attendance' => $attendance,
            'routePrefix' => $this->routePrefix(request()),
        ]);
    }

    public function update(
        Request $request,
        Attendance $attendance,
        AttendanceService $attendanceService,
    ): RedirectResponse {
        $validated = $request->validate([
            'check_in_at' => ['required', 'date_format:Y-m-d\TH:i,Y-m-d\TH:i:s'],
            'check_out_at' => ['nullable', 'date_format:Y-m-d\TH:i,Y-m-d\TH:i:s'],
            'correction_reason' => ['required', 'string', 'max:5000'],
        ]);
        $checkIn = Carbon::parse($validated['check_in_at'], Attendance::DISPLAY_TIMEZONE)->utc();
        $checkOut = isset($validated['check_out_at'])
            ? Carbon::parse($validated['check_out_at'], Attendance::DISPLAY_TIMEZONE)->utc()
            : null;
        if ($checkIn->isFuture() || $checkOut?->isFuture()) {
            throw ValidationException::withMessages([
                $checkIn->isFuture() ? 'check_in_at' : 'check_out_at' => 'The attendance time cannot be in the future.',
            ]);
        }

        DB::transaction(function () use ($request, $attendance, $attendanceService, $checkIn, $checkOut, $validated): void {
            $corrected = $attendanceService->correct(
                $attendance,
                $request->user(),
                $checkIn,
                $checkOut,
                $validated['correction_reason'],
            );
            $member = $corrected->member;
            ActivityLog::record($request, 'Attendance corrected', 'Attendance', ActivityLog::details([
                'Member' => trim($member->first_name.' '.$member->last_name),
                'Check-in' => ActivityLog::localTimestamp($corrected->check_in_at),
                'Check-out' => $corrected->check_out_at ? ActivityLog::localTimestamp($corrected->check_out_at) : 'Open visit',
                'Correction reason' => $validated['correction_reason'],
            ]), $corrected);
        });

        return redirect()
            ->route($this->routePrefix($request).'attendance.index')
            ->with('success', 'Attendance was corrected and the original values were recorded.');
    }

    private function routePrefix(Request $request): string
    {
        return str_starts_with((string) $request->route()->getName(), 'staff.')
            ? 'staff.'
            : 'admin.';
    }
}
