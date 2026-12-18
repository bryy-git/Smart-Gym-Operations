<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\OnlineApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(Request $request): RedirectResponse|View
    {
        $user = $this->activeAuthenticatedUser($request);

        if ($user !== null) {
            return $this->redirectForRole($user);
        }

        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->activeAuthenticatedUser($request);

        if ($user !== null) {
            return $this->redirectForRole($user);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([
            'email' => trim($validated['email']),
            'password' => $validated['password'],
            'account_status' => 'Active',
        ])) {
            $email = mb_strtolower(trim($validated['email']));
            $accountExists = User::query()->whereRaw('LOWER(email) = ?', [$email])->exists();

            if (! $accountExists) {
                $application = OnlineApplication::query()
                    ->awaitingReview()
                    ->where('email_verification_status', 'Verified')
                    ->whereNotNull('password_hash')
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->first();

                if ($application !== null && Hash::check($validated['password'], $application->password_hash)) {
                    throw ValidationException::withMessages([
                        'email' => 'Your member application is still pending approval. You can sign in after gym staff approve it.',
                    ]);
                }
            }

            throw ValidationException::withMessages([
                'email' => 'The provided credentials are invalid.',
            ]);
        }

        $request->session()->regenerate();

        return $this->redirectForRole($request->user());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function redirectForRole(?User $user): RedirectResponse
    {
        return match ($user?->role) {
            'Admin' => redirect()->route('admin.dashboard'),
            'Staff' => redirect()->route('staff.dashboard'),
            'Member' => redirect()->route('member.dashboard'),
            default => redirect()->route('profile.edit'),
        };
    }

    private function activeAuthenticatedUser(Request $request): ?User
    {
        $user = Auth::user();

        if ($user instanceof User && $user->account_status === 'Active') {
            return $user;
        }

        if ($user !== null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return null;
    }
}
