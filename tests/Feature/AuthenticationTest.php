<?php

namespace Tests\Feature;

use App\Jobs\DeliverNotificationEmail;
use App\Mail\SignupVerificationLink;
use App\Models\Member;
use App\Models\OnlineApplication;
use App\Models\User;
use App\Services\PasswordResetService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['auth.password_reset_cache_store' => 'array']);
        Cache::store('array')->flush();

        Schema::dropIfExists('members');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('user_id');
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('email', 190)->unique();
            $table->string('password');
            $table->string('role', 20);
            $table->string('account_status', 20);
            $table->timestamps();
        });

        $this->createActivityLogsTable();

        Schema::create('notifications', function (Blueprint $table): void {
            $table->bigIncrements('notification_id');
            $table->foreignId('user_id')->constrained('users', 'user_id');
            $table->string('notification_type', 80);
            $table->string('title', 180);
            $table->text('message');
            $table->unsignedBigInteger('related_record_id')->nullable();
            $table->boolean('is_read')->default(false);
            $table->dateTime('created_at');
        });
        Schema::create('notification_deliveries', function (Blueprint $table): void {
            $table->bigIncrements('delivery_id');
            $table->foreignId('notification_id')->constrained('notifications', 'notification_id')->cascadeOnDelete();
            $table->string('delivery_channel', 20);
            $table->string('delivery_status', 20);
            $table->dateTime('sent_at')->nullable();
            $table->text('error_details')->nullable();
        });

        Schema::create('online_applications', function (Blueprint $table): void {
            $table->bigIncrements('application_id');
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email', 190);
            $table->string('phone', 30);
            $table->date('date_of_birth')->nullable();
            $table->string('email_verification_status', 20)->nullable();
            $table->string('application_status', 20);
            $table->dateTime('submitted_at');
            $table->foreignId('reviewed_by')->nullable()->constrained('users', 'user_id');
            $table->dateTime('reviewed_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->dateTime('expires_at');
        });
        (require database_path('migrations/2026_12_07_000000_add_credentials_to_online_applications.php'))->up();

        Schema::create('members', function (Blueprint $table): void {
            $table->bigIncrements('member_id');
            $table->unsignedBigInteger('user_id')->unique();
            $table->unsignedBigInteger('application_id')->nullable()->unique();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('phone', 30);
            $table->date('date_of_birth')->nullable();
            $table->string('member_status', 20);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->foreign('user_id')->references('user_id')->on('users');
            $table->foreign('created_by')->references('user_id')->on('users');
        });
    }

    public function test_login_regenerates_session_and_redirects_by_role(): void
    {
        $admin = $this->makeUser('Admin', 'admin@example.test');
        $this->get('/login')->assertOk()->assertSee('Log in');
        $sessionId = $this->app['session']->getId();

        $staff = $this->makeUser('Staff', 'staff@example.test');
        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'test-password-123',
        ])->assertRedirect('/admin/dashboard');

        $this->assertNotSame($sessionId, $this->app['session']->getId());
        $this->post('/login', [
            'email' => $staff->email,
            'password' => 'test-password-123',
        ])->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin);
        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post('/login', [
            'email' => $staff->email,
            'password' => 'test-password-123',
        ])->assertRedirect('/staff/dashboard');

        $member = $this->makeUser('Member', 'member@example.test');
        $this->post('/logout');
        $this->post('/login', [
            'email' => $member->email,
            'password' => 'test-password-123',
        ])->assertRedirect('/member/dashboard');
    }

    public function test_auth_forms_expose_accessible_errors_and_clear_submission_feedback(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('for="email"', false)
            ->assertSee('autocomplete="username"', false)
            ->assertSee('data-loading-label="Signing in..."', false)
            ->assertSee('Don’t have an account?')
            ->assertSee('href="'.route('applications.create').'">Sign up</a>', false)
            ->assertSee('Forgot your password?');

        $this->from('/login')->post('/login', [
            'email' => 'missing@example.test',
            'password' => 'incorrect-password',
        ])->assertRedirect('/login');

        $this->get('/login')
            ->assertOk()
            ->assertSee('id="validation-summary" role="alert"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="email-error"', false)
            ->assertSee('id="email-error"', false)
            ->assertSee('missing@example.test');

        $this->get('/forgot-password')->assertOk()->assertSee('Request a password reset link');

        $this->get(route('password.reset'))
            ->assertOk()
            ->assertSee('Use at least 8 characters, including a letter and a number.')
            ->assertSee('Confirm new password')
            ->assertSee('Back to log in')
            ->assertSee('data-loading-label="Resetting password..."', false);
    }

    public function test_invalid_and_disabled_credentials_share_a_generic_error(): void
    {
        $this->makeUser('Admin', 'disabled@example.test', 'Disabled');
        $payload = [
            'email' => 'disabled@example.test',
            'password' => 'incorrect-password',
        ];

        $this->from('/login')->post('/login', $payload)
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'The provided credentials are invalid.']);

        $this->from('/login')->post('/login', [
            'email' => 'missing@example.test',
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors(['email' => 'The provided credentials are invalid.']);

        $this->assertGuest();
    }

    public function test_pending_member_application_shows_approval_message_only_with_matching_password(): void
    {
        OnlineApplication::create([
            'first_name' => 'Test',
            'last_name' => 'Applicant',
            'email' => 'pending@example.test',
            'phone' => '555-0150',
            'email_verification_status' => 'Verified',
            'application_status' => 'Pending',
            'submitted_at' => now(),
            'expires_at' => now()->addDays(30),
            'password_hash' => Hash::make('Gympass1'),
        ]);

        $this->from('/login')->post('/login', [
            'email' => 'PENDING@example.test', 'password' => 'Gympass1',
        ])->assertRedirect('/login')->assertSessionHasErrors([
            'email' => 'Your member application is still pending approval. You can sign in after gym staff approve it.',
        ]);
        $this->assertGuest();

        $this->from('/login')->post('/login', [
            'email' => 'pending@example.test', 'password' => 'wrong-password',
        ])->assertSessionHasErrors(['email' => 'The provided credentials are invalid.']);
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        RateLimiter::clear('127.0.0.1');

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->from('/login')->post('/login', [
                'email' => 'missing@example.test',
                'password' => 'incorrect-password',
            ])->assertRedirect('/login');
        }

        $this->from('/login')->post('/login', [
            'email' => 'missing@example.test',
            'password' => 'incorrect-password',
        ])->assertTooManyRequests();
    }

    public function test_members_can_only_update_their_own_profile_fields(): void
    {
        $memberUser = $this->makeUser('Member', 'member@example.test');
        $member = Member::create([
            'user_id' => $memberUser->user_id,
            'first_name' => 'Taylor',
            'last_name' => 'Member',
            'phone' => '555-0101',
            'member_status' => 'Active',
        ]);

        $this->actingAs($memberUser)
            ->get('/profile')
            ->assertOk()
            ->assertSee('My profile')
            ->assertSee('aria-current="page">View profile</span>', false)
            ->assertSee('class="sidebar-portal-brand" href="'.route('member.dashboard').'"', false)
            ->assertSee('555-0101');

        $this->get('/profile/edit')
            ->assertOk()
            ->assertSee('aria-current="page">Edit profile</span>', false)
            ->assertSee('aria-controls="member-mobile-navigation"', false);

        $this->put('/profile', [
            'first_name' => 'Updated',
            'last_name' => 'Member',
            'email' => $memberUser->email,
            'phone' => '555-0199',
            'date_of_birth' => null,
            'role' => 'Admin',
            'account_status' => 'Disabled',
        ])->assertRedirect(route('profile.edit'));

        $memberUser->refresh();
        $member->refresh();
        $this->assertSame('Updated', $memberUser->first_name);
        $this->assertSame('Updated', $member->first_name);
        $this->assertSame('555-0199', $member->phone);
        $this->assertSame('Member', $memberUser->role);
        $this->assertSame('Active', $memberUser->account_status);
        $this->assertDatabaseCount('users', 1);
        $this->get(route('member.activity-logs.index'))->assertOk()
            ->assertSeeText('Profile updated')
            ->assertSeeText('First name: Updated')
            ->assertSeeText('Phone: 555-0199');
    }

    public function test_password_change_requires_current_password_and_hashes_new_password(): void
    {
        $user = $this->makeUser('Staff', 'staff@example.test');
        $this->actingAs($user);

        $this->put('/profile/password', [
            'current_password' => 'wrong-password',
            'password' => 'Newpass1',
            'password_confirmation' => 'Newpass1',
        ])->assertSessionHasErrors('current_password');

        $sessionId = $this->app['session']->getId();
        $this->put('/profile/password', [
            'current_password' => 'test-password-123',
            'password' => 'Newpass1',
            'password_confirmation' => 'Newpass1',
        ])->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertTrue(Hash::check('Newpass1', $user->password));
        $this->assertFalse(Hash::check('test-password-123', $user->password));
        $this->assertNotSame($sessionId, $this->app['session']->getId());
    }

    public function test_staff_cannot_issue_password_reset_codes(): void
    {
        $staff = $this->makeUser('Staff', 'staff@example.test');
        $this->actingAs($staff)->get('/staff/members/1/password-reset')->assertNotFound();
        $this->actingAs($staff)->post('/staff/members/1/password-reset/issue')->assertNotFound();
    }

    public function test_reset_code_expires_after_the_configured_window(): void
    {
        $user = $this->makeUser('Staff', 'staff@example.test');
        $token = app(PasswordResetService::class)->issue($user);
        $this->travel(61)->minutes();
        $this->from('/password/reset')->put('/password/reset', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'expired-reset-password-789',
            'password_confirmation' => 'expired-reset-password-789',
        ])->assertSessionHasErrors('token');
        $this->assertTrue(Hash::check('test-password-123', $user->fresh()->password));
    }

    public function test_signup_rejects_short_passwords_and_requires_a_letter_and_a_number(): void
    {
        foreach (['Short12', 'OnlyLetters', '12345678'] as $password) {
            $this->postJson('/create-account/verification-link', [
                'first_name' => 'Test', 'last_name' => 'Applicant', 'email' => 'applicant@example.test',
                'phone' => '555-0150', 'password' => $password, 'password_confirmation' => $password,
            ])->assertUnprocessable()->assertJsonValidationErrors('password');
        }

        $this->assertDatabaseCount('online_applications', 0);
    }

    public function test_existing_sign_in_email_does_not_receive_a_signup_verification_link(): void
    {
        Mail::fake();
        $this->makeUser('Member', 'existing@example.test');
        $this->followingRedirects()->from('/create-account')->post('/create-account/verification-link', [
            'first_name' => 'Test', 'last_name' => 'Applicant', 'email' => 'Existing@example.test',
            'phone' => '555-0150', 'password' => 'Gympass1', 'password_confirmation' => 'Gympass1',
        ])->assertOk()
            ->assertSee('This email is already registered. Please log in or use a different email address.')
            ->assertSee('name="first_name"', false)
            ->assertSee('name="email"', false)
            ->assertDontSee('If this email can be used, a verification link was sent');
        $this->assertDatabaseCount('online_applications', 0);
        Mail::assertNothingSent();
    }

    public function test_online_application_creates_member_only_after_staff_approval_without_email(): void
    {
        Notification::fake();
        Bus::fake([DeliverNotificationEmail::class]);
        $staff = $this->makeUser('Staff', 'staff@example.test');
        $admin = $this->makeUser('Admin', 'admin@example.test');
        $this->makeUser('Admin', 'disabled-admin@example.test', 'Disabled');
        $this->get('/create-account')->assertOk()->assertSee('Send verification link')
            ->assertDontSee('Check Application Status');
        $this->get('/application-status')->assertNotFound();
        $this->post('/application-status')->assertNotFound();
        $this->submitApplication();
        $application = OnlineApplication::sole();
        $this->assertDatabaseCount('members', 0);
        $this->assertDatabaseCount('users', 3);
        $this->assertNull($application->status_code_hash);
        $this->assertTrue(Hash::check('Gympass1', $application->password_hash));
        $title = 'New member application #'.$application->getKey();
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->getKey(), 'title' => $title, 'is_read' => false, 'related_record_id' => $application->getKey(),
        ]);
        $this->assertDatabaseCount('notification_deliveries', 1);
        $this->assertDatabaseHas('notification_deliveries', ['delivery_channel' => 'In-system', 'delivery_status' => 'Sent']);

        $this->get('/login')->assertOk()->assertSee('Application submitted.')
            ->assertDontSee('Check Application Status');
        $this->post('/login', ['email' => $application->email, 'password' => 'Gympass1'])
            ->assertSessionHasErrors('email');

        $review = route('staff.applications.review', $application);
        $decision = route('staff.applications.decide', $application);
        $this->patch($decision, ['decision' => 'Approved', 'identity_confirmed' => '1'])
            ->assertRedirect(route('login'));
        $notice = $admin->notifications()->sole();
        $viewNotice = route('admin.notifications.open', $notice);
        $this->actingAs($admin)->get(route('admin.notifications.preview'))->assertOk()
            ->assertSee($title)->assertSee('Test Applicant')->assertSee($viewNotice);
        $this->get($viewNotice)->assertRedirect(route('admin.applications.review', $application));
        $notice->update(['related_record_id' => null]);
        $this->get($viewNotice)->assertRedirect(route('admin.applications.review', $application));
        $this->actingAs($staff)->get(route('staff.applications.index'))->assertOk()->assertSee($application->email);
        $this->get($review)->assertOk()->assertSee('Approve application');
        $this->from($review)->patch($decision, ['decision' => 'Approved'])->assertSessionHasErrors('identity_confirmed');
        $this->patch($decision, ['decision' => 'Approved', 'identity_confirmed' => '1'])->assertRedirect($review);
        $this->from($review)->patch($decision, ['decision' => 'Approved', 'identity_confirmed' => '1'])
            ->assertSessionHasErrors('decision');

        $this->assertDatabaseHas('members', ['application_id' => $application->getKey(), 'member_status' => 'Active']);
        $this->assertDatabaseHas('online_applications', [
            'application_id' => $application->getKey(), 'application_status' => 'Approved',
            'reviewed_by' => $staff->getKey(), 'password_hash' => null,
        ]);
        $this->post('/logout');
        $this->post('/login', ['email' => $application->email, 'password' => 'Gympass1'])
            ->assertRedirect(route('member.dashboard'));
        Notification::assertNothingSent();
        Bus::assertNotDispatched(DeliverNotificationEmail::class);
    }

    public function test_rejected_applicants_can_reapply_and_pending_applications_expire(): void
    {
        $this->submitApplication();
        $rejected = OnlineApplication::sole();
        $admin = $this->makeUser('Admin', 'admin@example.test');
        $this->actingAs($admin)->patch(route('admin.applications.decide', $rejected), [
            'decision' => 'Rejected', 'decision_reason' => 'Internal review notes',
        ])->assertRedirect(route('admin.applications.review', $rejected));
        $this->post('/logout');

        $this->submitApplication();
        $this->travel(30)->days();
        $this->artisan('applications:expire')->assertSuccessful();

        $this->assertDatabaseCount('online_applications', 2);
        $this->assertDatabaseHas('online_applications', ['application_status' => 'Rejected', 'password_hash' => null]);
        $this->assertDatabaseHas('online_applications', ['application_status' => 'Expired', 'password_hash' => null]);
        $this->assertDatabaseCount('members', 0);
    }

    public function test_signup_verification_link_expires_after_ten_minutes(): void
    {
        $url = $this->requestSignupVerificationLink();
        $this->travel(11)->minutes();
        [$path, $query] = $this->verificationLinkRequest($url);

        $this->get($path.'?'.http_build_query($query))
            ->assertRedirect(route('applications.create'))
            ->assertSessionHasErrors('email');
        $this->assertDatabaseCount('online_applications', 0);
        $this->get(route('applications.create'))->assertOk()
            ->assertSee('name="first_name" value="Test"', false)
            ->assertSee('That verification link expired or was already used.')
            ->assertSee('Send a new verification link');
    }

    public function test_signup_verification_link_can_only_submit_once(): void
    {
        $url = $this->submitApplication();
        [$path, $query] = $this->verificationLinkRequest($url);

        $this->get($path.'?'.http_build_query($query))
            ->assertRedirect(route('applications.create'));
        $this->assertDatabaseCount('online_applications', 1);
    }

    public function test_resending_signup_verification_link_invalidates_the_previous_link(): void
    {
        $oldUrl = $this->requestSignupVerificationLink();
        [, $oldQuery] = $this->verificationLinkRequest($oldUrl);
        $this->post(route('applications.verification.send'), [
            'email' => 'applicant@example.test', 'resend' => '1',
        ])->assertRedirect(route('applications.create'));

        $newUrl = null;
        Mail::assertSent(SignupVerificationLink::class, function (SignupVerificationLink $mail) use (&$newUrl, $oldUrl): bool {
            if ($mail->verificationUrl === $oldUrl) {
                return false;
            }

            $newUrl = $mail->verificationUrl;

            return true;
        });
        $this->assertIsString($newUrl);
        [$oldPath] = $this->verificationLinkRequest($oldUrl);
        [$newPath, $newQuery] = $this->verificationLinkRequest($newUrl);
        $this->get($oldPath.'?'.http_build_query($oldQuery))
            ->assertRedirect(route('applications.create'));
        $this->get($newPath.'?'.http_build_query($newQuery))->assertOk();
    }

    private function submitApplication(): string
    {
        $applicationCount = OnlineApplication::query()->count();
        $url = $this->requestSignupVerificationLink();
        [$path, $query] = $this->verificationLinkRequest($url);

        // The link must work if opened outside the browser session that started signup.
        $this->app['session']->forget(['signup_pending_email', 'signup_pending_application']);
        $this->get($path.'?'.http_build_query($query))->assertOk()->assertSee('Verify email and submit application');
        $this->assertDatabaseCount('online_applications', $applicationCount);
        $this->post(route('applications.verification.submit'), $query)->assertRedirect(route('login'));

        return $url;
    }

    private function requestSignupVerificationLink(): string
    {
        Mail::fake();
        $this->post('/create-account/verification-link', [
            'first_name' => 'Test', 'last_name' => 'Applicant', 'email' => 'applicant@example.test',
            'phone' => '555-0150', 'password' => 'Gympass1', 'password_confirmation' => 'Gympass1',
        ])
            ->assertRedirect(route('applications.create'));

        $this->get(route('applications.create'))->assertOk()
            ->assertSee('name="first_name" value="Test"', false)
            ->assertSee('name="email" type="email" value="applicant@example.test"', false)
            ->assertSee('A verification link was sent to')
            ->assertSee('Update details and send a new link')
            ->assertSee('Resend link to applicant@example.test')
            ->assertDontSee('Gympass1')
            ->assertDontSee('If this email can be used, a verification link was sent');

        $url = null;
        Mail::assertSent(SignupVerificationLink::class, function (SignupVerificationLink $mail) use (&$url): bool {
            $url = $mail->verificationUrl;

            return true;
        });

        $this->assertIsString($url);

        return $url;
    }

    private function verificationLinkRequest(string $url): array
    {
        $path = parse_url($url, PHP_URL_PATH);
        $query = [];
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return [$path, $query];
    }

    private function makeUser(string $role, string $email, string $status = 'Active'): User
    {
        return User::create([
            'first_name' => 'Test',
            'last_name' => $role,
            'email' => $email,
            'password' => 'test-password-123',
            'role' => $role,
            'account_status' => $status,
        ]);
    }
}
