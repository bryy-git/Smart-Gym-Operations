<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetLink as PasswordResetLinkMail;
use App\Models\User;
use App\Services\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function __construct(private readonly PasswordResetService $passwordResetService) {}

    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email', 'max:190']]);
        $email = trim($validated['email']);
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
            ->where('account_status', 'Active')
            ->first();

        if ($user !== null) {
            $token = $this->passwordResetService->issue($user);
            $url = route('password.reset', ['email' => $user->email, 'token' => $token]);

            try {
                Mail::to($user->email)->send(new PasswordResetLinkMail($url));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return redirect()->route('password.request')->with(
            'status', 'If an active account uses that email, a password reset link has been sent.',
        );
    }

    public function edit(Request $request): Response
    {
        return response()->view('auth.reset-password', [
            'email' => $request->query('email'),
            'token' => $request->query('token'),
        ])->header('Cache-Control', 'no-store');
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
                    'token' => 'This password reset link is invalid or has expired. Request a new one.',
                ]);
        }

        return redirect()
            ->route('login')
            ->with('status', 'Your password has been reset. You can now sign in.');
    }
}
