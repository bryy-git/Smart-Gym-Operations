<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\OnlineApplication;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OnlineApplicationController extends Controller
{
    public function create(): View
    {
        return view('applications.create');
    }

    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['required', 'string', 'max:30'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'password' => ['bail', 'required', 'string', Password::default(), 'confirmed', 'max:72', function ($attribute, $value, $fail): void {
                if (strlen($value) > 72) {
                    $fail('The password is too long. Use a shorter password.');
                }
            }],
        ]);

        if ($this->emailInUse($validated['email'])) {
            throw ValidationException::withMessages([
                'email' => 'This email is already in use. Log in with your existing account or enter a different email.',
            ]);
        }

        $submittedAt = now();
        $applicationData = [
            ...Arr::only($validated, ['first_name', 'last_name', 'phone', 'date_of_birth']),
            'email' => $validated['email'],
            'password_hash' => Hash::make($validated['password']),
            'application_status' => 'Pending',
            'submitted_at' => $submittedAt,
            'expires_at' => $submittedAt->copy()->addDays(30),
        ];

        DB::transaction(function () use ($applicationData, $notifications): void {
            $notifications->notifyAdminsOfApplication(OnlineApplication::create($applicationData));
        }, 3);

        return redirect()->route('login')->with(
            'status',
            'Application submitted. Visit the gym front desk to confirm your details and ask for an update. You can sign in after staff approve your application.',
        );
    }

    public function index(Request $request): View
    {
        OnlineApplication::expirePending();

        return view('applications.index', [
            ...$this->portal($request),
            'applications' => OnlineApplication::query()
                ->orderByRaw("CASE WHEN application_status = 'Pending' THEN 0 ELSE 1 END")
                ->latest('submitted_at')->latest('application_id')->paginate(15),
        ]);
    }

    public function review(Request $request, OnlineApplication $application): View
    {
        return view('applications.review', [
            ...$this->portal($request),
            'application' => $application->load('reviewer'),
        ]);
    }

    public function decide(Request $request, OnlineApplication $application): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['Approved', 'Rejected'])],
            'identity_confirmed' => ['accepted_if:decision,Approved'],
            'decision_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            DB::transaction(function () use ($request, $application, $validated): void {
                $application = OnlineApplication::query()->whereKey($application->getKey())
                    ->awaitingReview()->lockForUpdate()->first();
                if ($application === null) {
                    throw ValidationException::withMessages(['decision' => 'This application is no longer awaiting review.']);
                }

                $reviewerId = $request->user()->user_id;
                if ($validated['decision'] === 'Approved') {
                    $this->createMember($application, $reviewerId);
                }

                $application->update([
                    'application_status' => $validated['decision'],
                    'reviewed_by' => $reviewerId,
                    'reviewed_at' => now(),
                    'decision_reason' => $validated['decision_reason'] ?? null,
                    'password_hash' => null,
                ]);

                ActivityLog::record($request, 'Member application '.strtolower($validated['decision']),
                    'Online Application', ActivityLog::details([
                        'Applicant' => trim($application->first_name.' '.$application->last_name),
                        'Decision' => $validated['decision'],
                    ]), $application);
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            if (! $this->emailInUse($application->email)) {
                throw $exception;
            }

            throw ValidationException::withMessages(['decision' => 'A sign-in account already uses this email address.']);
        }

        return redirect()->route($this->portal($request)['routePrefix'].'applications.review', $application)
            ->with('success', 'Application '.strtolower($validated['decision']).'.');
    }

    private function createMember(OnlineApplication $application, int $reviewerId): void
    {
        if ($application->password_hash === null) {
            throw ValidationException::withMessages(['decision' => 'Ask the applicant to submit a new application with a password.']);
        }

        if ($this->emailInUse($application->email)) {
            throw ValidationException::withMessages(['decision' => 'A sign-in account already uses this email address.']);
        }

        $name = $application->only(['first_name', 'last_name']);
        $user = User::create([
            ...$name,
            'email' => $application->email,
            'password' => $application->password_hash,
            'role' => 'Member',
            'account_status' => 'Active',
        ]);

        Member::create([
            ...$name,
            'user_id' => $user->getKey(),
            'application_id' => $application->getKey(),
            'phone' => $application->phone,
            'date_of_birth' => $application->date_of_birth,
            'member_status' => 'Active',
            'created_by' => $reviewerId,
        ]);
    }

    private function emailInUse(string $email): bool
    {
        return User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->exists();
    }

    private function portal(Request $request): array
    {
        $audience = strtolower($request->user()->role);

        return ['layout' => 'layouts.'.$audience, 'routePrefix' => $audience.'.'];
    }
}
