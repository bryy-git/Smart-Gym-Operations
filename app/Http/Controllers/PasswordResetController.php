<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Member;
use App\Services\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function __construct(private readonly PasswordResetService $passwordResetService) {}

    public function memberReset(Request $request, Member $member): Response
    {
        $member->load('user');
        abort_unless($member->user?->role === 'Member' && $member->user->account_status === 'Active', 404);
        $audience = strtolower($request->user()->role);

        return response()->view('members.password-reset', [
            'member' => $member,
            'layout' => 'layouts.'.$audience,
            'routePrefix' => $audience.'.',
            'resetCode' => $request->session()->pull('member_reset_code.'.$member->getKey()),
        ])->header('Cache-Control', 'no-store');
    }

    public function issueForMember(Request $request, Member $member): RedirectResponse
    {
        $member->load('user');
        abort_unless($member->user?->role === 'Member' && $member->user->account_status === 'Active', 404);
        $request->validate([
            'identity_confirmed' => ['required', 'accepted'],
        ]);

        ActivityLog::record($request, 'Member password reset requested', 'Member', 'Staff-assisted password reset.', $member);
        $code = $this->passwordResetService->issue($member->user);

        return redirect()->route(strtolower($request->user()->role).'.members.password-reset', $member)
            ->with('member_reset_code.'.$member->getKey(), $code);
    }

    public function edit(): View
    {
        return view('auth.reset-password');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'token' => ['required', 'string', 'alpha_num:ascii', 'size:64'],
            'password' => ['bail', 'required', 'string', Password::default(), 'confirmed', 'max:72', function ($attribute, $value, $fail): void {
                if (strlen($value) > 72) {
                    $fail('The password is too long. Use a shorter password.');
                }
            }],
        ]);

        if (! $this->passwordResetService->reset(
            trim($validated['email']),
            $validated['token'],
            $validated['password'],
        )) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'token' => 'This password reset code is invalid or has expired.',
                ]);
        }

        return redirect()
            ->route('login')
            ->with('status', 'Your password has been reset. You can now sign in.');
    }
}
