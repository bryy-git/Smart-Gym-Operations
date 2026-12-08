<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\MemberProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('profile.show', [
            'user' => $user,
            'member' => $user->role === 'Member' ? $user->member : null,
        ]);
    }

    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'member' => $user->role === 'Member' ? $user->member : null,
        ]);
    }

    public function update(Request $request, MemberProfileService $profileService): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $member = $user->role === 'Member' ? $user->member : null;

        $rules = [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:190',
                Rule::unique('users', 'email')->ignore($user->user_id, 'user_id'),
            ],
        ];

        if ($member !== null) {
            $rules['phone'] = ['required', 'string', 'max:30'];
            $rules['date_of_birth'] = ['nullable', 'date', 'before_or_equal:today'];
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($request, $profileService, $user, $member, $validated): void {
            $changes = $profileService->update($user, $member, $validated);
            if ($changes !== [] && $user->role === 'Member') {
                ActivityLog::record($request, 'Profile updated', 'Account', ActivityLog::details($changes));
            }
        });

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Your profile has been updated.');
    }

    public function updatePassword(Request $request, MemberProfileService $profileService): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'string',
                Password::default(),
                'confirmed',
                'different:current_password',
            ],
        ]);

        /** @var User $user */
        $user = $request->user();
        DB::transaction(function () use ($request, $profileService, $user, $validated): void {
            $profileService->updatePassword($user, $validated['password']);
            if ($user->role === 'Member') {
                ActivityLog::record($request, 'Password changed', 'Account', 'Your new sign-in password was saved.');
            }
        });

        $request->session()->regenerate();

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Your password has been changed.');
    }
}
