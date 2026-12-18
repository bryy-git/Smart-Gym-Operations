<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\OnlineApplication;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OnlineApplicationController extends Controller
{
    private const VERIFICATION_TTL_MINUTES = 10;

    public function create(Request $request): View
    {
        if ($request->boolean('restart')) {
            $pendingEmail = $request->session()->get('signup_pending_email');
            if (is_string($pendingEmail)) {
                Cache::store(config('auth.password_reset_cache_store'))
                    ->forget($this->verificationCacheKey($pendingEmail));
            }
            $request->session()->forget(['signup_pending_email', 'signup_pending_application', 'signup_verified_email', 'signup_form_draft']);
        }

        $pendingEmail = $request->session()->get('signup_pending_email');
        $pendingRecord = is_string($pendingEmail)
            ? Cache::store(config('auth.password_reset_cache_store'))->get($this->verificationCacheKey($pendingEmail))
            : null;
        $verificationLinkPending = is_array($pendingRecord)
            && isset($pendingRecord['token_hash'], $pendingRecord['application'])
            && is_array($pendingRecord['application']);

        return view('applications.create', [
            'pendingEmail' => $pendingEmail,
            'verificationLinkPending' => $verificationLinkPending,
            'applicationDraft' => $request->session()->get('signup_form_draft', $pendingRecord['application'] ?? []),
        ]);
    }

    public function sendVerificationLink(Request $request): RedirectResponse
    {
        if ($request->boolean('resend')) {
            $validated = $request->validate(['email' => ['required', 'email', 'max:190']]);
            $pendingEmail = $request->session()->get('signup_pending_email');
            $pendingApplication = Cache::store(config('auth.password_reset_cache_store'))
                ->get($this->verificationCacheKey(mb_strtolower(trim($validated['email']))));
            if (! is_array($pendingApplication) || ! is_string($pendingEmail) || mb_strtolower($pendingEmail) !== mb_strtolower(trim($validated['email']))) {
                return back()->withErrors([
                    'email' => 'The verification link expired or is no longer valid. Re-enter your password and send a new link.',
                ]);
            }
        } else {
            $validated = $request->validate([
                'first_name' => ['required', 'string', 'max:100'],
                'last_name' => ['required', 'string', 'max:100'],
                'phone' => ['required', 'string', 'max:30'],
                'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
                'email' => ['required', 'email', 'max:190'],
                'password' => ['bail', 'required', 'string', Password::default(), 'confirmed', 'max:72', function ($attribute, $value, $fail): void {
                    if (strlen($value) > 72) {
                        $fail('The password is too long. Use a shorter password.');
                    }
                }],
            ]);
        }
        $email = mb_strtolower(trim($validated['email']));
        RateLimiter::clear('signup-verification-attempts:'.hash('sha256', $email.'|'.$request->ip()));
        $cache = Cache::store(config('auth.password_reset_cache_store'));
        if ($this->emailInUse($email)) {
            $cache->forget($this->verificationCacheKey($email));
            $request->session()->forget(['signup_pending_email', 'signup_pending_application', 'signup_verified_email', 'signup_form_draft']);
            $input = $request->boolean('resend')
                ? [...Arr::only($pendingApplication['application'] ?? [], ['first_name', 'last_name', 'phone', 'date_of_birth']), 'email' => $email]
                : $request->except(['_token', 'password', 'password_confirmation']);

            return back()->withInput($input)->withErrors([
                'email' => 'This email is already registered. Please log in or use a different email address.',
            ]);
        }

        if (! $request->boolean('resend')) {
            $request->session()->forget(['signup_verified_email', 'signup_pending_application']);
            $application = [
                ...Arr::only($validated, ['first_name', 'last_name', 'phone', 'date_of_birth']),
                'password_hash' => Hash::make($validated['password']),
            ];
        } else {
            $application = $pendingApplication['application'] ?? null;
        }
        $request->session()->put('signup_pending_email', $email);
        $formInput = [...Arr::only($application, ['first_name', 'last_name', 'phone', 'date_of_birth']), 'email' => $email];
        $request->session()->put('signup_form_draft', $formInput);

        $token = Str::random(64);
        $cache->put($this->verificationCacheKey($email), [
            'token_hash' => hash('sha256', $token),
            'application' => $application,
        ], now()->addMinutes(self::VERIFICATION_TTL_MINUTES));

        try {
            $url = route('applications.verification.confirm', ['email' => $email, 'token' => $token]);
            Mail::to($email)->send(new \App\Mail\SignupVerificationLink($url));
        } catch (\Throwable $exception) {
            $cache->forget($this->verificationCacheKey($email));
            $request->session()->forget(['signup_pending_email', 'signup_pending_application']);
            report($exception);

            return back()->withInput()->withErrors(['email' => 'The verification email could not be sent. Please try again later.']);
        }

        return redirect()->route('applications.create')->withInput($formInput);
    }

    public function showEmailVerification(Request $request): Response|RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'token' => ['required', 'string', 'alpha_num:ascii', 'size:64'],
        ]);
        $email = mb_strtolower(trim($validated['email']));
        $record = Cache::store(config('auth.password_reset_cache_store'))->get($this->verificationCacheKey($email));

        if (
            ! is_array($record)
            || ! isset($record['token_hash'], $record['application'])
            || ! is_array($record['application'])
            || ! hash_equals((string) $record['token_hash'], hash('sha256', $validated['token']))
        ) {
            return redirect()->route('applications.create')->withErrors([
                'email' => 'This verification link is invalid or has expired. Start again to request a new link.',
            ]);
        }

        return response()->view('applications.verify-email', [
            'email' => $email,
            'token' => $validated['token'],
        ])->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
    }

    public function verifyEmail(Request $request, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'token' => ['required', 'string', 'alpha_num:ascii', 'size:64'],
        ]);
        $email = mb_strtolower(trim($validated['email']));
        $cache = Cache::store(config('auth.password_reset_cache_store'));
        $key = $this->verificationCacheKey($email);

        return $cache->lock($key.':lock', 10)->block(5, function () use ($cache, $key, $request, $notifications, $validated, $email): RedirectResponse {
            $record = $cache->get($key);
            if (
                ! is_array($record)
                || ! isset($record['token_hash'], $record['application'])
                || ! is_array($record['application'])
                || ! hash_equals((string) $record['token_hash'], hash('sha256', $validated['token']))
                || $this->emailInUse($email)
            ) {
                return redirect()->route('applications.create')->withErrors([
                    'email' => 'This verification link is invalid or has expired. Start again to request a new link.',
                ]);
            }

            $response = $this->createApplication($request, $notifications, $record['application'], $email);
            $cache->forget($key);

            return $response;
        });
    }

    private function createApplication(Request $request, NotificationService $notifications, array $applicationData, string $email): RedirectResponse
    {
        if ($this->emailInUse($email)) {
            throw ValidationException::withMessages([
                'email' => 'This email is already in use. Log in with your existing account or verify a different email.',
            ]);
        }

        $submittedAt = now();
        $applicationData = [
            ...$applicationData,
            'email' => $email,
            'email_verification_status' => 'Verified',
            'application_status' => 'Pending',
            'submitted_at' => $submittedAt,
            'expires_at' => $submittedAt->copy()->addDays(30),
        ];

        DB::transaction(function () use ($applicationData, $notifications): void {
            $notifications->notifyAdminsOfApplication(OnlineApplication::create($applicationData));
        }, 3);
        $request->session()->forget(['signup_verified_email', 'signup_pending_email', 'signup_pending_application']);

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

    private function verificationCacheKey(string $email): string
    {
        return 'auth:signup-verification:'.hash('sha256', mb_strtolower(trim($email)));
    }

    private function portal(Request $request): array
    {
        $audience = strtolower($request->user()->role);

        return ['layout' => 'layouts.'.$audience, 'routePrefix' => $audience.'.'];
    }
}
