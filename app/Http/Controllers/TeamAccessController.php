<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TeamAccessController extends Controller
{
    public function index(): View
    {
        return view('settings.team-access', ['team' => User::query()->whereIn('role', ['Admin', 'Staff'])->orderBy('role')->orderBy('first_name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'role' => ['required', Rule::in(['Admin', 'Staff'])],
            'password' => ['required', 'string', Password::default()],
        ]);
        $data += $this->validateRfidCard($request);
        $passwordHash = Hash::make($data['password']);
        DB::transaction(function () use ($request, $data, $passwordHash): void {
            $user = new User([...$data, 'password' => $passwordHash, 'account_status' => 'Active']);
            $this->saveTeamAccount($user);
            ActivityLog::record($request, 'Team account created', 'User', ActivityLog::details([
                'Account' => trim($user->first_name.' '.$user->last_name),
                'Email' => $user->email,
                'Role' => $user->role,
                'Sign-in' => $user->account_status,
                ...($user->rfid_uid !== null ? ['Scan card' => 'Assigned'] : []),
            ]), $user);
        });
        return back()->with('status', 'Team account created.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless(in_array($user->role, ['Admin', 'Staff'], true), 404);
        if ($request->input('account_status') === 'Inactive') {
            $request->merge(['account_status' => 'Disabled']);
        }
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->user_id, 'user_id')],
            'role' => ['required', Rule::in(['Admin', 'Staff'])],
            'account_status' => ['required', Rule::in(['Active', 'Disabled'])],
        ]);
        $data += $this->validateRfidCard($request, $user);
        DB::transaction(function () use ($request, $user, $data): void {
            $user->fill($data);
            $this->saveTeamAccount($user);
            if ($user->wasChanged(['first_name', 'last_name', 'email', 'role', 'account_status', 'rfid_uid'])) {
                ActivityLog::record($request, 'Team account updated', 'User', ActivityLog::details([
                    'Account' => trim($user->first_name.' '.$user->last_name),
                    ...ActivityLog::changedFields($user, ['email' => 'Email', 'role' => 'Role', 'account_status' => 'Sign-in']),
                    ...($user->wasChanged('rfid_uid') ? ['Scan card' => $user->rfid_uid === null ? 'Removed' : 'Assigned'] : []),
                ]), $user);
            }
        });
        return back()->with('status', 'Team account updated.');
    }

    private function validateRfidCard(Request $request, ?User $user = null): array
    {
        $data = $request->validate(['rfid_uid' => ['sometimes', 'nullable', 'string', 'max:29']]);
        if (! isset($data['rfid_uid'])) {
            return $data;
        }

        $request->merge(['rfid_uid' => strtoupper(str_replace(':', '', $data['rfid_uid']))]);
        $uniqueUid = Rule::unique('users', 'rfid_uid');
        if ($user !== null) {
            $uniqueUid->ignore($user);
        }

        return $request->validate([
            'rfid_uid' => [
                'bail', 'required', 'regex:/\A(?:[A-F0-9]{8}|[A-F0-9]{14}|[A-F0-9]{20})\z/',
                $uniqueUid, Rule::unique('members', 'rfid_uid'),
            ],
        ], ['rfid_uid.unique' => 'This RFID card is already assigned.']);
    }

    private function saveTeamAccount(User $user): void
    {
        try {
            $user->save();
        } catch (UniqueConstraintViolationException $exception) {
            if (! $user->isDirty('rfid_uid') || ! str_contains($exception->getPrevious()?->getMessage() ?? '', 'rfid_uid')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['rfid_uid' => 'This RFID card is already assigned.']);
        }
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless(in_array($user->role, ['Admin', 'Staff'], true), 404);
        abort_if($user->user_id === $request->user()->user_id, 422, 'You cannot delete your own account.');
        DB::transaction(function () use ($request, $user): void {
            $user->delete();
            $name = trim($user->first_name.' '.$user->last_name);
            ActivityLog::record($request, 'Team account deleted', 'User', "{$name}'s {$user->role} account was deleted.", $user);
        });
        return back()->with('status', 'Team account deleted.');
    }
}
