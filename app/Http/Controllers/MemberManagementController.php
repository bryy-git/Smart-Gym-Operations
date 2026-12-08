<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class MemberManagementController extends Controller
{
    private const ACTIVE_MEMBERSHIP_DELETE_MESSAGE = 'This member cannot be deleted while their membership is active. You can deactivate their account.';

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:190'],
            'status' => ['nullable', Rule::in(['Active', 'Inactive'])],
        ]);

        $routePrefix = $this->routePrefix($request);
        $query = Member::query()->with('user');
        if ($routePrefix === 'admin.') {
            $query->withExists('activeMemberships');
        }

        if (! empty($validated['search'])) {
            $term = mb_strtolower($validated['search']);
            $pattern = '%'.$term.'%';
            $query->where(function (Builder $members) use ($pattern): void {
                $members
                    ->whereRaw('LOWER(members.first_name) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(members.last_name) LIKE ?', [$pattern])
                    ->orWhereHas('user', function (Builder $users) use ($pattern): void {
                        $users->whereRaw('LOWER(email) LIKE ?', [$pattern]);
                    });
            });
        }

        if (! empty($validated['status'])) {
            $query->where('member_status', $validated['status']);
        }

        $members = $query
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('member_id')
            ->paginate(10)
            ->appends($request->query());

        return view('members.index', [
            'layout' => $this->layout($request),
            'routePrefix' => $routePrefix,
            'members' => $members,
            'totalMemberCount' => Member::query()->count(),
            'activeMemberCount' => Member::query()->where('member_status', 'Active')->count(),
            'inactiveMemberCount' => Member::query()->where('member_status', 'Inactive')->count(),
            'search' => $validated['search'] ?? '',
            'status' => $validated['status'] ?? '',
            'hasFilters' => filled($validated['search'] ?? null) || filled($validated['status'] ?? null),
        ]);
    }

    public function create(Request $request): View
    {
        return view('members.form', [
            'layout' => $this->layout($request),
            'routePrefix' => $this->routePrefix($request),
            'mode' => 'create',
            'member' => null,
            'user' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
            'phone' => ['required', 'string', 'max:30'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $rfidUid = $this->validatedRfidUid($request);

        $member = DB::transaction(function () use ($validated, $request, $rfidUid): Member {
            $user = User::create([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'Member',
                'account_status' => 'Active',
            ]);

            $member = new Member([
                'user_id' => $user->user_id,
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'phone' => $validated['phone'],
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'member_status' => 'Active',
                'created_by' => $request->user()->user_id,
            ]);
            $member->rfid_uid = $rfidUid;
            $this->saveMember($member);
            ActivityLog::record($request, 'Member created', 'Member', ActivityLog::details([
                'Member' => trim($member->first_name.' '.$member->last_name),
                'Membership account' => $member->member_status,
                'Sign-in' => $user->account_status,
                ...($rfidUid !== null ? ['Scan card' => 'Assigned'] : []),
            ]), $member);

            return $member;
        });

        return redirect()
            ->route($this->routePrefix($request).'members.show', $member)
            ->with('success', 'Member created successfully.');
    }

    public function show(Request $request, Member $member): View
    {
        $routePrefix = $this->routePrefix($request);
        $member->load('user');
        $deletionBlocked = $routePrefix === 'admin.' && $member->activeMemberships()->exists();

        return view('members.show', [
            'layout' => $this->layout($request),
            'routePrefix' => $routePrefix,
            'member' => $member,
            'user' => $member->user,
            'memberships' => $member->memberships()->with('plan')->orderByDesc('start_date')->orderByDesc('membership_id')->get(),
            'statusesMismatch' => $this->statusesMismatch($member),
            'deletionBlocked' => $deletionBlocked,
            'deletionBlockedMessage' => self::ACTIVE_MEMBERSHIP_DELETE_MESSAGE,
        ]);
    }

    public function edit(Request $request, Member $member): View
    {
        $member->load('user');

        return view('members.form', [
            'layout' => $this->layout($request),
            'routePrefix' => $this->routePrefix($request),
            'mode' => 'edit',
            'member' => $member,
            'user' => $member->user,
        ]);
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        $member->load('user');

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:190',
                Rule::unique('users', 'email')->ignore($member->user->user_id, 'user_id'),
            ],
            'phone' => ['required', 'string', 'max:30'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $updatesRfidCard = $request->has('rfid_uid');
        $rfidUid = $updatesRfidCard ? $this->validatedRfidUid($request, $member) : null;

        DB::transaction(function () use ($request, $member, $validated, $updatesRfidCard, $rfidUid): void {
            $lockedMember = Member::query()
                ->whereKey($member->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $user = User::query()
                ->whereKey($lockedMember->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $user->first_name = $validated['first_name'];
            $user->last_name = $validated['last_name'];
            $user->email = $validated['email'];
            $user->save();

            $lockedMember->first_name = $validated['first_name'];
            $lockedMember->last_name = $validated['last_name'];
            $lockedMember->phone = $validated['phone'];
            $lockedMember->date_of_birth = $validated['date_of_birth'] ?? null;
            if ($updatesRfidCard) {
                $lockedMember->rfid_uid = $rfidUid;
            }
            $this->saveMember($lockedMember);
            if ($lockedMember->wasChanged(['first_name', 'last_name', 'phone', 'date_of_birth', 'rfid_uid']) || $user->wasChanged('email')) {
                ActivityLog::record($request, 'Member details updated', 'Member', ActivityLog::details([
                    'Member' => trim($lockedMember->first_name.' '.$lockedMember->last_name),
                    ...ActivityLog::changedFields($lockedMember, ['phone' => 'Phone']),
                    ...ActivityLog::changedFields($user, ['email' => 'Email']),
                    ...($lockedMember->wasChanged('date_of_birth') ? ['Date of birth' => $lockedMember->date_of_birth?->toDateString()] : []),
                    ...($lockedMember->wasChanged('rfid_uid') ? ['Scan card' => $lockedMember->rfid_uid === null ? 'Removed' : 'Assigned'] : []),
                ]), $lockedMember);
            }
        });

        return redirect()
            ->route($this->routePrefix($request).'members.show', $member)
            ->with('success', 'Member updated successfully.');
    }

    public function confirmStatus(Request $request, Member $member, string $targetStatus): View
    {
        abort_unless(in_array($targetStatus, ['Active', 'Inactive'], true), 404);
        $member->load('user');

        return view('members.status-confirmation', [
            'layout' => $this->layout($request),
            'routePrefix' => $this->routePrefix($request),
            'member' => $member,
            'user' => $member->user,
            'targetStatus' => $targetStatus,
            'targetAccountStatus' => $targetStatus === 'Inactive' ? 'Disabled' : 'Active',
            'statusesMismatch' => $this->statusesMismatch($member),
        ]);
    }

    public function confirmDelete(Member $member): View|RedirectResponse
    {
        if ($member->activeMemberships()->exists()) {
            return redirect()->route('admin.members.show', $member)
                ->with('error', self::ACTIVE_MEMBERSHIP_DELETE_MESSAGE);
        }

        return view('members.delete-confirmation', ['member' => $member->load('user')]);
    }

    public function destroy(Request $request, Member $member): RedirectResponse
    {
        $request->validate([
            'confirm_member_deletion' => ['required', 'accepted'],
        ], [
            'confirm_member_deletion.*' => 'Confirm that you want to permanently delete this member.',
        ]);

        $deleted = DB::transaction(function () use ($request, $member): bool {
            $member = Member::query()->whereKey($member->getKey())->lockForUpdate()->firstOrFail();
            $user = $member->user()->lockForUpdate()->firstOrFail();
            abort_unless($user->role === 'Member', 409);

            if ($member->activeMemberships()->lockForUpdate()->exists()) {
                return false;
            }

            $memberId = $member->getKey();
            $membershipIds = $member->memberships()->select('membership_id');
            $attendanceIds = $member->attendances()->select('attendance_id');

            DB::table('concerns')->where('member_id', $memberId)->delete();
            DB::table('attendance_corrections')->whereIn('attendance_id', $attendanceIds)->delete();
            DB::table('payments')->whereIn('membership_id', $membershipIds)->delete();
            $member->membershipRequests()->delete();
            $member->attendances()->delete();
            $member->memberships()->delete();
            $user->notifications()->delete();

            $member->delete();
            $user->delete();
            $name = trim($member->first_name.' '.$member->last_name);
            ActivityLog::record($request, 'Member permanently deleted', 'Member', "{$name}'s member profile and sign-in account were permanently deleted.", $member);

            return true;
        }, 3);

        if (! $deleted) {
            return redirect()->route('admin.members.show', $member, 303)
                ->with('error', self::ACTIVE_MEMBERSHIP_DELETE_MESSAGE);
        }

        return redirect()->route('admin.members.index', status: 303)
            ->with('success', 'Member permanently deleted.');
    }

    public function updateRfidCard(Request $request, Member $member): RedirectResponse
    {
        $uid = $this->validatedRfidUid($request, $member);
        DB::transaction(function () use ($request, $member, $uid): void {
            $member->rfid_uid = $uid;
            $this->saveMember($member);
            if ($member->wasChanged('rfid_uid')) {
                ActivityLog::record($request, $uid === null ? 'RFID card removed' : 'RFID card assigned', 'Member', ActivityLog::details([
                    'Member' => trim($member->first_name.' '.$member->last_name),
                    'Scan card' => $uid === null ? 'Removed' : 'Assigned',
                ]), $member);
            }
        });

        return redirect()
            ->route($this->routePrefix($request).'members.show', $member)
            ->with('rfid_card_status', $uid === null ? 'RFID card removed.' : 'RFID card saved.');
    }

    private function validatedRfidUid(Request $request, ?Member $member = null): ?string
    {
        $validated = $request->validate([
            'rfid_uid' => [$member ? 'present' : 'required', 'nullable', 'string', 'max:29'],
        ], ['rfid_uid.required' => 'Click Add card and scan an RFID card.']);

        $uid = $validated['rfid_uid'];
        if ($uid !== null) {
            $uid = strtoupper(str_replace(':', '', $uid));
            $uniqueUid = Rule::unique('members', 'rfid_uid');
            if ($member !== null) {
                $uniqueUid->ignore($member);
            }
            $request->merge(['rfid_uid' => $uid]);
            $request->validate([
                'rfid_uid' => [
                    'required',
                    'regex:/\A(?:[A-F0-9]{8}|[A-F0-9]{14}|[A-F0-9]{20})\z/',
                    $uniqueUid,
                    Rule::unique('users', 'rfid_uid'),
                ],
            ]);
        }

        return $uid;
    }

    private function saveMember(Member $member): void
    {
        try {
            $member->save();
        } catch (UniqueConstraintViolationException $exception) {
            if (! $member->isDirty('rfid_uid')) {
                throw $exception;
            }
            throw ValidationException::withMessages([
                'rfid_uid' => 'This RFID card is already assigned to another member.',
            ]);
        }
    }

    public function updateStatus(Request $request, Member $member, string $targetStatus): RedirectResponse
    {
        abort_unless(in_array($targetStatus, ['Active', 'Inactive'], true), 404);

        $request->validate([
            'confirm_status_change' => ['required', 'accepted'],
        ]);

        DB::transaction(function () use ($request, $member, $targetStatus): void {
            $lockedMember = Member::query()
                ->whereKey($member->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $user = User::query()
                ->whereKey($lockedMember->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedMember->member_status = $targetStatus;
            $user->account_status = $targetStatus === 'Inactive' ? 'Disabled' : 'Active';

            $lockedMember->save();
            $user->save();
            if ($lockedMember->wasChanged('member_status') || $user->wasChanged('account_status')) {
                ActivityLog::record($request, 'Member marked '.$targetStatus, 'Member', ActivityLog::details([
                    'Member' => trim($lockedMember->first_name.' '.$lockedMember->last_name),
                    'Member status' => $lockedMember->member_status,
                    'Sign-in' => $user->account_status,
                ]), $lockedMember);
            }
        });

        return redirect()
            ->route($this->routePrefix($request).'members.show', $member)
            ->with('success', 'Member and user account statuses updated successfully.');
    }

    private function layout(Request $request): string
    {
        return $this->routePrefix($request) === 'staff.' ? 'layouts.staff' : 'layouts.admin';
    }

    private function routePrefix(Request $request): string
    {
        return str_starts_with((string) $request->route()->getName(), 'staff.')
            ? 'staff.'
            : 'admin.';
    }

    private function statusesMismatch(Member $member): bool
    {
        return ! (
            ($member->member_status === 'Active' && $member->user->account_status === 'Active')
            || ($member->member_status === 'Inactive' && $member->user->account_status === 'Disabled')
        );
    }
}
