<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipRequest;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.occupancy_store' => 'array']);

        foreach ([
            'notifications',
            'attendance',
            'system_settings',
            'activity_logs',
            'online_applications',
            'gym_closures',
            'operating_schedules',
            'payments',
            'membership_requests',
            'memberships',
            'membership_plans',
            'members',
            'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('user_id');
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('email', 190)->unique();
            $table->string('password');
            $table->string('role', 20);
            $table->string('account_status', 20);
            $table->string('rfid_uid', 20)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('operating_schedules', function (Blueprint $table): void {
            $table->bigIncrements('schedule_id');
            $table->unsignedTinyInteger('day_of_week');
            $table->time('opening_time');
            $table->time('closing_time');
            $table->boolean('is_open')->default(true);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('system_settings', function (Blueprint $table): void {
            $table->string('setting_key')->primary();
            $table->string('setting_value')->nullable();
        });

        Schema::create('gym_closures', function (Blueprint $table): void {
            $table->bigIncrements('closure_id');
            $table->string('title', 180);
            $table->text('reason')->nullable();
            $table->dateTime('start_datetime');
            $table->dateTime('end_datetime');
            $table->string('closure_status', 20);
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
        });

        Schema::create('online_applications', function (Blueprint $table): void {
            $table->bigIncrements('application_id');
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email', 190);
            $table->string('phone', 30);
            $table->date('date_of_birth')->nullable();
            $table->string('email_verification_status', 20);
            $table->string('application_status', 20);
            $table->dateTime('submitted_at');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->dateTime('expires_at');
        });

        $this->createActivityLogsTable();

        Schema::create('members', function (Blueprint $table): void {
            $table->bigIncrements('member_id');
            $table->unsignedBigInteger('user_id')->unique();
            $table->unsignedBigInteger('application_id')->nullable();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('phone', 30);
            $table->date('date_of_birth')->nullable();
            $table->string('member_status', 20);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('membership_plans', function (Blueprint $table): void {
            $table->bigIncrements('plan_id');
            $table->string('plan_name', 120);
            $table->text('description')->nullable();
            $table->unsignedInteger('duration_days');
            $table->decimal('price', 10, 2);
            $table->string('plan_status', 20);
            $table->timestamps();
        });

        Schema::create('memberships', function (Blueprint $table): void {
            $table->bigIncrements('membership_id');
            $table->unsignedBigInteger('member_id');
            $table->unsignedBigInteger('plan_id');
            $table->string('plan_name_snapshot', 120);
            $table->decimal('plan_price_snapshot', 10, 2);
            $table->unsignedInteger('plan_duration_snapshot');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('membership_status', 20);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('membership_requests', function (Blueprint $table): void {
            $table->bigIncrements('request_id');
            $table->unsignedBigInteger('member_id');
            $table->unsignedBigInteger('membership_id')->nullable();
            $table->unsignedBigInteger('plan_id')->nullable();
            $table->unsignedBigInteger('requested_by');
            $table->string('request_type', 30);
            $table->string('request_status', 20);
            $table->text('request_reason')->nullable();
            $table->dateTime('requested_at');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('decision_reason')->nullable();
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->bigIncrements('payment_id');
            $table->unsignedBigInteger('membership_id');
            $table->decimal('amount', 10, 2);
            $table->string('payment_method', 20);
            $table->string('reference_number', 150)->nullable();
            $table->dateTime('payment_date');
            $table->unsignedBigInteger('received_by');
            $table->text('notes')->nullable();
            $table->dateTime('created_at')->nullable();
        });

        Schema::create('attendance', function (Blueprint $table): void {
            $table->bigIncrements('attendance_id');
            $table->unsignedBigInteger('member_id');
            $table->dateTime('check_in_at');
            $table->dateTime('check_out_at')->nullable();
            $table->string('attendance_source', 30);
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->bigIncrements('notification_id');
            $table->unsignedBigInteger('user_id');
            $table->string('notification_type', 80);
            $table->string('title', 180);
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->dateTime('created_at');
        });
    }

    public function test_admin_dashboard_uses_database_metrics_and_payment_totals(): void
    {
        Carbon::setTestNow('2026-11-03 20:00:00');
        $admin = $this->makeUser('Admin', 'admin@example.test');
        $this->makeUser('Staff', 'staff@example.test');
        $activeUser = $this->makeUser('Member', 'active@example.test');
        $inactiveUser = $this->makeUser('Member', 'inactive@example.test');
        $activeMember = $this->makeMember($activeUser, 'Active', 'Person', 'Active');
        $inactiveMember = $this->makeMember($inactiveUser, 'Inactive', 'Person', 'Inactive');
        $today = today();

        $currentMembership = $this->makeMembership(
            $activeMember,
            'Monthly Plan',
            $today->copy()->subDays(10)->toDateString(),
            $today->copy()->addDays(3)->toDateString(),
        );
        $this->makeMembership(
            $activeMember,
            'Old Plan',
            $today->copy()->subDays(40)->toDateString(),
            $today->copy()->subDay()->toDateString(),
        );

        $currentPayment = $this->makePayment($currentMembership, $admin, '150.00', now());
        $this->makePayment(
            $currentMembership,
            $admin,
            '500.00',
            now()->copy()->startOfMonth()->subDay(),
        );

        Attendance::create([
            'member_id' => $activeMember->member_id,
            'check_in_at' => now()->copy()->subHours(2),
            'check_out_at' => now()->copy()->subHour(),
            'attendance_source' => 'Staff-assisted',
        ]);
        Attendance::create([
            'member_id' => $activeMember->member_id,
            'check_in_at' => now()->copy()->subMinutes(20),
            'check_out_at' => null,
            'attendance_source' => 'Member self-service',
        ]);
        Attendance::create([
            'member_id' => $inactiveMember->member_id,
            'check_in_at' => now()->copy()->subDay(),
            'check_out_at' => null,
            'attendance_source' => 'Staff-assisted',
        ]);

        MembershipRequest::create([
            'member_id' => $activeMember->member_id,
            'requested_by' => $activeUser->user_id,
            'membership_id' => $currentMembership->membership_id,
            'request_type' => 'Renewal',
            'request_status' => 'Pending',
            'requested_at' => now(),
        ]);
        DB::table('notifications')->insert([
            'user_id' => $admin->user_id,
            'notification_type' => 'System',
            'title' => 'Dashboard test notification',
            'message' => 'Unread dashboard notification.',
            'is_read' => false,
            'created_at' => now(),
        ]);
        DB::table('activity_logs')->insert([
            'user_id' => $admin->user_id,
            'action' => 'Payment recorded',
            'affected_entity' => 'Payment',
            'affected_record_id' => $currentPayment->payment_id,
            'description' => 'A test payment was recorded.',
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertViewHas('totalMembers', 2)
            ->assertViewHas('activeMemberships', 1)
            ->assertViewHas('expiringMembershipCount', 1)
            ->assertViewHas('grossRevenue', 150.0)
            ->assertViewHas('pendingRequestCount', 1)
            ->assertViewHas('unreadNotificationCount', 1)
            ->assertViewHas('activities', fn ($activities): bool => $activities->count() === 1
                && $activities->first()->user?->email === 'admin@example.test')
            ->assertViewHas('attendance', fn (array $attendance): bool => $attendance['checkInsToday'] === 2
                && $attendance['currentlyInGym'] === 2)
            ->assertViewHas('attendanceChart', function (array $chart): bool {
                $byDate = collect($chart)->keyBy('period');
                $localToday = now()->setTimezone(Attendance::DISPLAY_TIMEZONE);

                return count($chart) === 7
                    && $byDate->get($localToday->format('M j'))['value'] === 1
                    && $byDate->get($localToday->copy()->subDay()->format('M j'))['value'] === 1;
            })
            ->assertViewHas('revenueChart', function (array $chart): bool {
                $byMonth = collect($chart)->keyBy('period');

                return count($chart) === 6
                    && $byMonth->get(now()->format('F Y'))['value'] === 150.0
                    && $byMonth->get(now()->copy()->subMonth()->format('F Y'))['value'] === 500.0;
            })
            ->assertSee('Total members')
            ->assertSee('2')
            ->assertSee('Active memberships')
            ->assertSee('Attendance trends')
            ->assertSee('Unique members per day')
            ->assertSeeInOrder(['Good morning, Test!', 'Today at the gym', 'Revenue this month', 'Needs attention', 'Trends', 'Recent activity'])
            ->assertSee('Last 6 months')
            ->assertSee('Payments received')
            ->assertDontSee('Pending online applications')
            ->assertDontSee('No items need attention.')
            ->assertSee('A test payment was recorded.')
            ->assertSee('Add member')
            ->assertSee('Record payment')
            ->assertSee('Expiring memberships')
            ->assertSee('₱150.00')
            ->assertSee(route('admin.membership-requests.index', ['status' => 'Pending']))
            ->assertSee(route('admin.memberships.index', ['status' => 'Expiring']));

        $this->get(route('admin.memberships.index', ['status' => 'Expiring']))
            ->assertOk()
            ->assertSee('href="'.route('admin.memberships.index').'"  aria-current="page"', false)
            ->assertViewHas('memberships', fn ($memberships): bool => $memberships->total() === 1)
            ->assertSee('Monthly Plan')
            ->assertDontSee('Old Plan');

        $this->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertSee('Recorded activity')
            ->assertSee('A test payment was recorded.');
    }

    public function test_gym_information_can_open_and_submit_the_add_team_account_form(): void
    {
        $admin = $this->makeUser('Admin', 'team-admin@example.test');
        $settings = route('admin.settings.gym-information.edit');
        $create = route('admin.settings.team-access.store');

        foreach ([$settings, route('admin.settings.team-access.index')] as $page) {
            $response = $this->actingAs($admin)->get($page)->assertOk();
            $document = new \DOMDocument;
            $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
            $xpath = new \DOMXPath($document);
            $this->assertSame(1, $xpath->query('//*[@data-team-access][.//button[@aria-controls="team-account-add"] and .//dialog[@id="team-account-add"]]')->length);
        }

        $this->from($settings)->post($create, ['team_action' => 'add'])->assertRedirect($settings)
            ->assertSessionHasErrors('first_name')->assertSessionHasInput('team_action', 'add');
        $this->withCookie(config('session.cookie'), session()->getId())
            ->get($settings)->assertOk()->assertSee('data-team-dialog-reopen', false);

        $this->from($settings)->post($create, [
            'team_action' => 'add',
            'first_name' => 'Front',
            'last_name' => 'Desk',
            'email' => 'front-desk@example.test',
            'role' => 'Staff',
            'password' => 'Gympass1',
            'rfid_uid' => '',
        ])->assertRedirect($settings)->assertSessionHas('status', 'Team account created.');
        $this->get($settings)->assertOk()->assertSeeText('front-desk@example.test');
    }

    public function test_admin_activity_is_recorded_and_remains_searchable_after_the_actor_is_deleted(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02 16:00:00', 'UTC'));
        $admin = $this->makeUser('Admin', 'audit-admin@example.test');
        $actor = $this->makeUser('Admin', 'audit-actor@example.test');
        $actor->update(['first_name' => 'Ari', 'last_name' => 'Santos']);
        $teamAccess = route('admin.settings.team-access.index');
        $logs = route('admin.activity-logs.index');
        $create = route('admin.settings.team-access.store');

        $this->actingAs($actor)->get($teamAccess)->assertOk()
            ->assertSee('data-enrollment-url="'.route('admin.rfid-enrollments.store').'"', false)
            ->assertSee('id="team-rfid-add"', false)
            ->assertSee('data-scan-rfid>Add card</button>', false);

        $this->from($teamAccess)->post($create, ['role' => 'Member'])
            ->assertSessionHasErrors(['first_name', 'role']);
        $this->assertDatabaseCount('activity_logs', 0);

        $this->from($teamAccess)->post($create, [
            'first_name' => 'Team',
            'last_name' => 'Account',
            'email' => 'audit-team@example.test',
            'role' => 'Staff',
            'password' => 'Gympass1',
        ])->assertRedirect($teamAccess);
        $created = User::query()->where('email', 'audit-team@example.test')->sole();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $actor->user_id,
            'actor_name' => 'Ari Santos',
            'action' => 'Team account created',
            'affected_entity' => 'User',
            'affected_record_id' => $created->user_id,
            'created_at' => '2026-12-02 16:00:00',
        ]);

        $this->actingAs($admin)->from($teamAccess)
            ->delete(route('admin.settings.team-access.destroy', $actor))->assertRedirect($teamAccess);
        $this->assertDatabaseHas('activity_logs', ['user_id' => null, 'actor_name' => 'Ari Santos']);

        $this->get(route('admin.activity-logs.index', ['search' => 'Ari Santos', 'date_from' => '2026-12-03', 'date_to' => '2026-12-03']))
            ->assertOk()->assertSeeText('Ari Santos')->assertSeeText('Team account created')->assertSeeText('Dec 3, 2026 12:00 AM')
            ->assertSeeText("Ari Santos's Admin account was deleted.")
            ->assertViewHas('activities', fn ($activities) => $activities->total() === 2);
        $this->get(route('admin.activity-logs.index', ['date_to' => '2026-12-02']))
            ->assertOk()->assertSeeText('No activity matches these filters.');
        $this->actingAs($created)->get($logs)->assertForbidden();
    }

    public function test_admin_activity_can_be_filtered_by_type_and_searched_by_display_label_or_reference(): void
    {
        $admin = $this->makeUser('Admin', 'activity-filters@example.test');
        DB::table('activity_logs')->insert([
            [
                'user_id' => $admin->user_id,
                'action' => 'Operating interval added',
                'affected_entity' => 'Operating schedule',
                'affected_record_id' => 42,
                'created_at' => '2026-12-03 00:00:00',
            ],
            [
                'user_id' => $admin->user_id,
                'action' => 'Payment recorded',
                'affected_entity' => 'Payment',
                'affected_record_id' => 42,
                'created_at' => '2026-12-03 01:00:00',
            ],
        ]);

        $this->actingAs($admin)->get(route('admin.activity-logs.index', ['search' => 'opening hours']))
            ->assertOk()
            ->assertSeeTextInOrder(['What happened', 'Description', 'Who did it', 'Gym opening hours added', 'A new opening and closing time was added to the gym schedule.'])
            ->assertDontSeeText('Gym hours #42')
            ->assertDontSeeText('Payment recorded');
        $this->get(route('admin.activity-logs.index', ['search' => 'Gym hours']))
            ->assertOk()->assertSeeText('Gym opening hours added')->assertDontSeeText('Payment recorded');
        $this->get(route('admin.activity-logs.index', ['search' => '#42', 'record_type' => 'Operating schedule']))
            ->assertOk()->assertSeeText('Gym opening hours added')->assertDontSeeText('Payment recorded')
            ->assertViewHas('activities', fn ($activities) => $activities->total() === 1);
    }

    public function test_admin_dashboard_handles_empty_data(): void
    {
        Carbon::setTestNow('2026-11-03 09:00:00');
        $admin = $this->makeUser('Admin', 'empty-admin@example.test');

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertViewHas('pendingRequestCount', 0)
            ->assertViewHas('activities', fn ($activities): bool => $activities->isEmpty())
            ->assertSee('Good afternoon, Test!')
            ->assertSee('class="portal-breadcrumb" aria-label="Breadcrumb"', false)
            ->assertSee('aria-current="page">Dashboard</span>', false)
            ->assertSee('class="sidebar-portal-brand"', false)
            ->assertDontSee('<a class="brand"', false)
            ->assertSee('No items need attention.')
            ->assertSee('No activities have been recorded yet.')
            ->assertSee('No check-ins recorded in this period.')
            ->assertSee('No payment records in this period.');
    }

    public function test_admin_can_filter_attendance_by_an_inclusive_custom_date_range(): void
    {
        Carbon::setTestNow('2026-11-03 09:00:00');
        $admin = $this->makeUser('Admin', 'attendance-admin@example.test');
        $member = $this->makeMember($this->makeUser('Member', 'attendance-member@example.test'), 'Gym', 'Member', 'Active');

        foreach (['2026-10-19 15:59:59', '2026-10-19 16:00:00', '2026-10-20 08:00:00', '2026-10-22 15:59:59', '2026-10-22 16:00:00'] as $checkIn) {
            Attendance::create([
                'member_id' => $member->member_id,
                'check_in_at' => $checkIn,
                'attendance_source' => 'Staff-assisted',
            ]);
        }
        $otherMember = $this->makeMember($this->makeUser('Member', 'attendance-other-member@example.test'), 'Another', 'Member', 'Active');
        Attendance::create([
            'member_id' => $otherMember->member_id,
            'check_in_at' => '2026-10-20 08:00:00',
            'attendance_source' => 'Member self-service',
        ]);

        $this->actingAs($admin)
            ->get('/admin/dashboard?attendance_from=2026-10-20&attendance_to=2026-10-22&revenue_range=12')
            ->assertOk()
            ->assertViewHas('attendanceChart', fn (array $chart): bool =>
                array_column($chart, 'period') === ['Oct 20', 'Oct 21', 'Oct 22']
                && array_column($chart, 'value') === [2, 0, 1])
            ->assertViewHas('revenueMonths', 12)
            ->assertSee('name="revenue_range" value="12"', false)
            ->assertSee('name="attendance_from" value="2026-10-20"', false)
            ->assertSee('name="attendance_to" value="2026-10-22"', false)
            ->assertSee('Oct 22, 2026: 1 member');

        $this->get('/admin/dashboard?attendance_from=2026-10-22&attendance_to=2026-10-22')
            ->assertOk()
            ->assertViewHas('attendanceChart', fn (array $chart): bool => array_column($chart, 'value') === [1])
            ->assertSee('cx="350"', false);

        $this->get('/admin/dashboard?attendance_from=2026-09-24&attendance_to=2026-10-23')
            ->assertOk()
            ->assertViewHas('attendanceChart', fn (array $chart): bool => count($chart) === 30);

        $this->get('/admin/dashboard?attendance_from=2026-09-20&attendance_to=2026-10-23')
            ->assertOk()
            ->assertViewHas('attendanceChart', fn (array $chart): bool => array_column($chart, 'value') === [0, 0, 0, 0, 5])
            ->assertSee('Daily attendance totals (up to 7 days per period)');
    }

    public function test_admin_dashboard_shows_date_errors_and_falls_back_to_the_default_range(): void
    {
        Carbon::setTestNow('2026-11-03 09:00:00');
        $admin = $this->makeUser('Admin', 'invalid-range-admin@example.test');

        $this->actingAs($admin)
            ->get('/admin/dashboard?attendance_from=2026-10-22&attendance_to=2026-10-20')
            ->assertOk()
            ->assertSee('End date must be on or after the start date.')
            ->assertSee('Showing Oct 28, 2026 to Nov 3, 2026.')
            ->assertViewHas('attendanceChart', fn (array $chart): bool => count($chart) === 7);

        $this->get('/admin/dashboard?attendance_from=2026-10-22&attendance_to=2026-11-04')
            ->assertOk()
            ->assertViewHas('attendanceDateErrors', fn ($errors): bool => $errors->has('attendance_to'));
    }

    public function test_sidebar_opens_the_active_navigation_group_for_admin(): void
    {
        $admin = $this->makeUser('Admin', 'navigation-admin@example.test');

        $response = $this->actingAs($admin)
            ->get('/admin/membership-plans')
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Membership plans')
            ->assertSee('aria-current="page">Membership Plans</span>', false)
            ->assertSee('class="sidebar-portal-brand"', false)
            ->assertSee('href="'.route('admin.memberships.index').'"', false)
            ->assertDontSee('#admin-analytics', false)
            ->assertSee('images/logo.png')
            ->assertSee('class="mobile-sidebar-toggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="mobile-navigation"', false)
            ->assertSee('class="hamburger-icon"', false)
            ->assertSee('class="mobile-sidebar" id="mobile-navigation" hidden', false)
            ->assertSee('aria-current="page"', false);

        $this->assertSame(
            2,
            preg_match_all(
                '/<details\b(?=[^>]*data-sidebar-group\b)(?=[^>]*\bopen\b)[^>]*>/',
                $response->getContent(),
            ),
        );

        $content = $response->getContent();
        $headerEnd = strpos($content, '</header>');
        $mobileNavigation = strpos($content, '<div class="mobile-sidebar" id="mobile-navigation" hidden>');
        $appShell = strpos($content, '<div class="app-shell">');

        $this->assertNotFalse($headerEnd);
        $this->assertNotFalse($mobileNavigation);
        $this->assertNotFalse($appShell);
        $this->assertLessThan($mobileNavigation, $headerEnd);
        $this->assertLessThan($appShell, $mobileNavigation);

        foreach (['/admin/settings/team-access' => 'Team access', '/profile' => 'View profile', '/profile/edit' => 'Edit profile'] as $path => $title) {
            $this->get($path)
                ->assertOk()
                ->assertSee('aria-current="page">'.$title.'</span>', false)
                ->assertSee('class="sidebar-portal-brand"', false)
                ->assertDontSee('<a class="brand"', false);
        }

        $teamMember = $this->makeUser('Staff', 'team@example.test');
        $this->put(route('admin.settings.team-access.update', $teamMember), [
            'first_name' => $teamMember->first_name,
            'last_name' => $teamMember->last_name,
            'email' => $teamMember->email,
            'role' => 'Staff',
            'account_status' => 'Disabled',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Disabled', $teamMember->fresh()->account_status);
    }

    public function test_staff_dashboard_shows_operational_trends_and_payment_totals(): void
    {
        Carbon::setTestNow('2026-11-03 12:00:00');

        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/admin/activity-logs')->assertRedirect('/login');
        $this->get('/staff/dashboard')->assertRedirect('/login');
        $this->get('/member/dashboard')->assertRedirect('/login');

        $admin = $this->makeUser('Admin', 'admin@example.test');
        $staff = $this->makeUser('Staff', 'staff@example.test');
        $memberUser = $this->makeUser('Member', 'member@example.test');
        $member = $this->makeMember($memberUser, 'Casey', 'Member', 'Active');
        $membership = $this->makeMembership($member, 'Monthly Plan', '2026-11-01', '2026-11-07');
        $this->makePayment($membership, $staff, '250.00', now());

        DB::table('gym_closures')->insert([
            'title' => 'Staff dashboard closure notice',
            'reason' => 'A scheduled maintenance closure.',
            'start_datetime' => now()->copy()->addDay(),
            'end_datetime' => now()->copy()->addDays(2),
            'closure_status' => 'Scheduled',
            'created_by' => $admin->user_id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        MembershipRequest::create([
            'member_id' => $member->member_id,
            'requested_by' => $memberUser->user_id,
            'request_type' => 'Renewal',
            'request_status' => 'Pending',
            'requested_at' => now(),
        ]);
        Attendance::create([
            'member_id' => $member->member_id,
            'check_in_at' => now(),
            'check_out_at' => null,
            'attendance_source' => 'Staff-assisted',
        ]);

        $this->actingAs($staff)
            ->get('/staff/dashboard')
            ->assertOk()
            ->assertSee('aria-current="page">Dashboard</span>', false)
            ->assertSee('class="sidebar-portal-brand" href="'.route('staff.dashboard').'"', false)
            ->assertSeeInOrder(['Today at the gym', 'Payments this month', 'Needs attention', 'Trends', 'Recent activity'])
            ->assertSee('Attendance trends')
            ->assertSee('Payments received')
            ->assertSee('250.00')
            ->assertViewHas('attendanceChart', fn (array $chart): bool => count($chart) === 7)
            ->assertViewHas('revenueChart', fn (array $chart): bool => count($chart) === 6 && $chart[5]['value'] === 250.0)
            ->assertSee('action="'.route('staff.dashboard').'#gym-activity"', false)
            ->assertSee('action="'.route('staff.dashboard').'#payment-trends"', false)
            ->assertSee('href="'.route('staff.payments.create').'"', false)
            ->assertSee('href="'.route('staff.members.create').'"', false)
            ->assertSee('Check-ins today')
            ->assertSee('Currently inside')
            ->assertSee('Pending membership requests')
            ->assertSee('Renewal')
            ->assertSee('Casey Member')
            ->assertSee('Staff dashboard closure notice')
            ->assertSee('Operating schedule')
            ->assertDontSee('Gym closures')
            ->assertDontSee('Revenue');

        $this->get('/staff/dashboard?attendance_from=2026-11-03&attendance_to=2026-11-03&revenue_range=12')
            ->assertOk()
            ->assertViewHas('attendanceChart', fn (array $chart): bool => array_column($chart, 'value') === [1])
            ->assertViewHas('revenueChart', fn (array $chart): bool => count($chart) === 12)
            ->assertSee('href="'.route('staff.dashboard', ['revenue_range' => 12]).'#gym-activity"', false);

        $this->actingAs($staff)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/staff/dashboard')->assertForbidden();
        $this->actingAs($staff)->get('/admin/activity-logs')->assertForbidden();
    }

    public function test_member_dashboard_only_shows_the_authenticated_members_data(): void
    {
        Carbon::setTestNow('2026-11-25 12:00:00');
        $admin = $this->makeUser('Admin', 'admin@example.test');
        $memberUser = $this->makeUser('Member', 'member@example.test');
        $otherUser = $this->makeUser('Member', 'other@example.test');
        $member = $this->makeMember($memberUser, 'Taylor', 'Member', 'Active');
        $otherMember = $this->makeMember($otherUser, 'Other', 'Person', 'Active');
        DB::table('gym_closures')->insert([
            'title' => 'Member dashboard closure notice',
            'reason' => 'A scheduled maintenance closure.',
            'start_datetime' => now()->copy()->addDay(),
            'end_datetime' => now()->copy()->addDays(2),
            'closure_status' => 'Scheduled',
            'created_by' => $admin->user_id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $membership = $this->makeMembership(
            $member,
            'Foundations Plan',
            today()->copy()->subDays(4)->toDateString(),
            today()->copy()->addDays(26)->toDateString(),
        );
        $renewal = $this->makeMembership(
            $member,
            'Scheduled Renewal',
            $membership->end_date->copy()->addDay()->toDateString(),
            $membership->end_date->copy()->addDays(30)->toDateString(),
        );
        $this->makeMembership(
            $otherMember,
            'Private Plan',
            today()->copy()->subDays(4)->toDateString(),
            today()->copy()->addDays(26)->toDateString(),
        );
        $earlierVisit = Attendance::create([
            'member_id' => $member->member_id,
            'check_in_at' => now()->copy()->subDays(45),
            'check_out_at' => now()->copy()->subDays(45)->addHour(),
            'attendance_source' => 'Member self-service',
        ]);
        $openVisit = Attendance::create([
            'member_id' => $member->member_id,
            'check_in_at' => now()->copy()->subMinutes(45),
            'attendance_source' => 'Member self-service',
        ]);
        Attendance::create([
            'member_id' => $otherMember->member_id,
            'check_in_at' => now()->copy()->subMinutes(12),
            'attendance_source' => 'Member self-service',
        ]);

        $this->actingAs($memberUser)
            ->get('/member/dashboard')
            ->assertOk()
            ->assertSee('aria-current="page">Dashboard</span>', false)
            ->assertSee('class="sidebar-portal-brand" href="'.route('member.dashboard').'"', false)
            ->assertSee('Foundations Plan')
            ->assertSee('Expires on')
            ->assertSee($renewal->end_date->format('M j, Y'))
            ->assertSee('Gym Hours Today')
            ->assertSee('Closed today')
            ->assertSee('View weekly schedule')
            ->assertSee('Gym Occupancy')
            ->assertSee('data-live-url="'.route('member.gym-occupancy.live').'"', false)
            ->assertViewHas('currentOccupancy', 2)
            ->assertSee(route('member.attendance.index'))
            ->assertDontSee(route('member.attendance.check-out', $openVisit))
            ->assertSee('Member dashboard closure notice')
            ->assertViewHas('attendanceCount', 1)
            ->assertViewHas('recentAttendance', fn ($visits): bool => $visits->modelKeys() === [$openVisit->getKey(), $earlierVisit->getKey()])
            ->assertDontSee('Private Plan')
            ->assertDontSee('11:48 AM');

        $this->actingAs($admin)->get('/member/dashboard')->assertForbidden();
        $this->getJson(route('member.attendance.occupancy'))->assertForbidden();
    }

    public function test_member_dashboard_shows_attendance_activity_and_groups_the_three_latest_visits(): void
    {
        Carbon::setTestNow('2026-11-28 16:00:00');
        $user = $this->makeUser('Member', 'grouped-visits@example.test');
        $member = $this->makeMember($user, 'Taylor', 'Member', 'Active');

        foreach (['2026-11-27 08:00:00', '2026-11-27 15:45:00', '2026-11-28 10:30:00', '2026-11-28 13:15:00'] as $date) {
            Attendance::create([
                'member_id' => $member->member_id,
                'check_in_at' => $date,
                'check_out_at' => Carbon::parse($date)->addHour(),
                'attendance_source' => 'Member self-service',
            ]);
        }

        $response = $this->actingAs($user)->get(route('member.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Membership</h2>', 'Gym Hours Today', 'Gym Occupancy</h2>', 'Attendance activity', 'Recent visits'], false)
            ->assertDontSeeText('Typical Gym Crowd')
            ->assertSee('href="'.route('member.attendance.index').'#member-attendance-session"', false)
            ->assertDontSeeText('2 gym days in 2026')
            ->assertDontSeeText('4 h 0 min at the gym')
            ->assertSeeText('4 visits in the last 30 days')
            ->assertSee('Nov 28, 2026 12:45 AM')
            ->assertDontSee('datetime="2026-11-27T16:00:00+08:00"', false);

        $this->assertSame(2, substr_count($response->getContent(), 'class="member-dashboard-visit-date"'));
        $this->assertSame(3, substr_count($response->getContent(), 'class="member-dashboard-visit"'));
    }

    public function test_member_dashboard_shows_local_gym_hours_and_accounts_for_closures(): void
    {
        Carbon::setTestNow('2026-11-25 03:00:00');
        $viewer = $this->makeUser('Member', 'viewer@example.test');
        $this->makeMember($viewer, 'Taylor', 'Member', 'Active');

        DB::table('operating_schedules')->insert([
            ['day_of_week' => 3, 'opening_time' => '06:00:00', 'closing_time' => '18:00:00', 'is_open' => true],
            ['day_of_week' => 3, 'opening_time' => '19:00:00', 'closing_time' => '21:00:00', 'is_open' => true],
            ['day_of_week' => 4, 'opening_time' => '06:00:00', 'closing_time' => '21:00:00', 'is_open' => false],
            ['day_of_week' => 5, 'opening_time' => '06:00:00', 'closing_time' => '21:00:00', 'is_open' => true],
            ['day_of_week' => 6, 'opening_time' => '06:00:00', 'closing_time' => '21:00:00', 'is_open' => true],
        ]);
        foreach ([
            ['Equipment servicing', '2026-11-25 04:00:00', '2026-11-25 06:00:00'],
            ['Electrical inspection', '2026-11-25 05:00:00', '2026-11-25 07:00:00'],
            ['Holiday closure', '2026-11-26 16:00:00', '2026-11-28 01:00:00'],
        ] as [$title, $start, $end]) {
            DB::table('gym_closures')->insert([
                'title' => $title,
                'start_datetime' => $start,
                'end_datetime' => $end,
                'closure_status' => 'Scheduled',
                'created_by' => $viewer->user_id,
            ]);
        }

        $this->actingAs($viewer)->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('Open now')
            ->assertSee('Closes at')
            ->assertSeeText('12:00 PM')
            ->assertSee('Closure notice')
            ->assertSee('Equipment servicing')
            ->assertViewHas('gymHours', fn (array $hours): bool =>
                count($hours['intervals']) === 3 && $hours['closesAt']->format('H:i P') === '12:00 +08:00');

        Carbon::setTestNow('2026-11-25 04:00:00');
        $this->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('Closed now')
            ->assertSeeText('today at 3:00 PM')
            ->assertViewHas('gymHours', fn (array $hours): bool =>
                $hours['closesAt'] === null && $hours['opensAt']->format('H:i') === '15:00');

        Carbon::setTestNow('2026-11-25 15:00:00');
        $this->get(route('member.dashboard'))
            ->assertOk()
            ->assertSeeText('Sat, Nov 28 at 9:00 AM')
            ->assertViewHas('gymHours', fn (array $hours): bool =>
                count($hours['intervals']) === 3
                && $hours['closure'] === null
                && $hours['opensAt']->format('Y-m-d H:i P') === '2026-11-28 09:00 +08:00');
    }

    public function test_member_dashboard_calendar_aligns_monday_first_and_keeps_all_leap_year_days(): void
    {
        Carbon::setTestNow('2013-01-05 12:00:00');
        $user = $this->makeUser('Member', 'calendar@example.test');
        $member = $this->makeMember($user, 'Calendar', 'Member', 'Active');
        foreach (['2012-01-01 08:00:00', '2012-02-29 08:00:00', '2012-12-31 08:00:00'] as $date) {
            Attendance::create([
                'member_id' => $member->member_id,
                'check_in_at' => $date,
                'check_out_at' => Carbon::parse($date)->addHour(),
                'attendance_source' => 'Member self-service',
            ]);
        }

        $this->actingAs($user)->get(route('member.dashboard', ['attendance_year' => 2012]))
            ->assertOk()
            ->assertViewHas('calendar', function (array $calendar): bool {
                $days = $calendar['days'];

                return $calendar['weekCount'] === 54
                    && $days[0]['date']->isMonday()
                    && $days[0]['outside']
                    && $days[6]['date']->toDateString() === '2012-01-01'
                    && $days[377]['date']->toDateString() === '2013-01-06'
                    && count(array_filter($days, fn ($day) => ! $day['outside'])) === 366;
            })
            ->assertSee('Wednesday, Feb 29, 2012 - Gym day')
            ->assertSee('Monday, Dec 31, 2012 - Gym day');

        $this->get(route('member.dashboard', ['attendance_year' => 2013]))
            ->assertOk()
            ->assertSee('No visits recorded in 2013.');
    }

    public function test_member_dashboard_calendar_marks_one_gym_day_per_manila_check_in_date(): void
    {
        Carbon::setTestNow('2026-01-03 15:00:00');
        $user = $this->makeUser('Member', 'gym-days@example.test');
        $member = $this->makeMember($user, 'Taylor', 'Member', 'Active');

        foreach ([
            ['2025-12-31 15:30:00', '2025-12-31 16:45:00'],
            ['2025-12-31 16:15:00', '2025-12-31 16:30:00'],
            ['2026-01-01 02:00:00', '2026-01-01 03:30:00'],
            ['2026-01-02 04:00:00', null],
            ['2026-01-03 16:30:00', null],
        ] as [$checkIn, $checkOut]) {
            $member->attendances()->create([
                'check_in_at' => $checkIn,
                'check_out_at' => $checkOut,
                'attendance_source' => 'Member self-service',
            ]);
        }

        $otherUser = $this->makeUser('Member', 'other-gym-days@example.test');
        $other = $this->makeMember($otherUser, 'Other', 'Member', 'Active');
        $other->attendances()->create([
            'check_in_at' => '2026-01-03 08:00:00',
            'attendance_source' => 'Member self-service',
        ]);

        $this->actingAs($user)->get(route('member.dashboard'))
            ->assertOk()
            ->assertViewHas('calendar', fn (array $calendar): bool => count(array_filter($calendar['days'], fn ($day) => $day['visited'])) === 2)
            ->assertSee('member-calendar-visited" role="listitem" title="Thursday, Jan 1, 2026 - Gym day"', false)
            ->assertSee('member-calendar-visited" role="listitem" title="Friday, Jan 2, 2026 - Gym day"', false)
            ->assertSee('member-calendar-no-visit" role="listitem" title="Saturday, Jan 3, 2026 - No visit yet"', false)
            ->assertSee('member-calendar-upcoming" role="listitem" title="Sunday, Jan 4, 2026 - Upcoming"', false);

        $this->get(route('member.dashboard', ['attendance_year' => 2025]))
            ->assertOk()
            ->assertSee('member-calendar-visited" role="listitem" title="Wednesday, Dec 31, 2025 - Gym day"', false)
            ->assertDontSee('member-calendar-upcoming');
    }

    public function test_member_dashboard_handles_upcoming_expired_and_unlinked_accounts(): void
    {
        Carbon::setTestNow('2026-11-25 12:00:00');
        $user = $this->makeUser('Member', 'status@example.test');
        $member = $this->makeMember($user, 'Status', 'Member', 'Active');
        $this->makeMembership($member, 'Expired Plan', '2026-10-01', '2026-10-30');
        $this->actingAs($user)->get(route('member.dashboard'))
            ->assertOk()->assertSee('Expired on')->assertSee('No visits yet.');

        $this->makeMembership($member, 'Upcoming Plan', '2026-12-01', '2026-12-30');
        $this->get(route('member.dashboard'))
            ->assertOk()->assertSee('Upcoming')->assertSee('Starts on')->assertSee('Dec 1, 2026');

        $this->actingAs($this->makeUser('Member', 'unlinked@example.test'))->get(route('member.dashboard'))
            ->assertOk()->assertSee('No member profile is linked to this account yet.');
    }

    public function test_occupancy_page_live_data_and_trend_are_shared_across_roles(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-15 09:45', 'Asia/Manila'));
        $admin = $this->makeUser('Admin', 'occupancy-admin@example.test');
        $staff = $this->makeUser('Staff', 'occupancy-staff@example.test');
        $user = $this->makeUser('Member', 'occupancy-member@example.test');
        $member = $this->makeMember($user, 'First', 'Visitor', 'Active');
        $other = $this->makeMember($this->makeUser('Member', 'private@example.test'), 'Private', 'Visitor', 'Active');
        $this->occupancySchedule([2, 3], '08:00:00', '12:00:00');
        DB::table('system_settings')->insert(['setting_key' => 'attendance.maximum_capacity', 'setting_value' => '1']);
        $this->occupancyVisit($member, '2026-04-15 08:15');
        $this->occupancyVisit($member, '2026-04-15 08:30');
        $visit = $this->occupancyVisit($other, '2026-04-15 09:15');
        $this->occupancyVisit($other, '2026-04-14 10:00'); // Stale open session.

        $this->getJson(route('member.gym-occupancy.live'))->assertUnauthorized();
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()->assertDontSee('href="'.route('admin.gym-occupancy.index').'"', false)
            ->assertSee('data-gym-metric="occupancy">2', false)
            ->assertDontSee('Weekly Crowd Heatmap')
            ->assertDontSee('View full analytics');
        $this->get(route('admin.gym-occupancy.index'))->assertOk()->assertSee('Weekly Crowd Heatmap')
            ->assertSee('data-history-url="'.route('admin.gym-occupancy.history', ['days' => 30]).'"', false)
            ->assertSee('Manage capacity');
        $this->getJson(route('member.gym-occupancy.live'))->assertForbidden();
        $snapshot = $this->getJson(route('admin.gym-occupancy.live', ['trend' => 1]))
            ->assertOk()->assertJsonPath('occupancy', 2)->assertJsonPath('percentage', 200)
            ->assertJsonPath('available_slots', 0)->assertJsonPath('status', 'over')
            ->assertJsonPath('today.highest', 2)->assertJsonPath('today.hours', [
                ['hour' => 8, 'peak' => 1],
                ['hour' => 9, 'peak' => 2],
            ])->assertJsonPath('updated_at', '2026-04-15T09:45:00+08:00');
        $points = array_merge(...$snapshot->json('today.segments'));
        $this->assertContains([Carbon::parse('2026-04-15 09:15', 'Asia/Manila')->timestamp, 2], $points);
        $this->assertSame(now()->timestamp, max(array_column($points, 0)));

        $this->actingAs($staff)->get(route('staff.dashboard'))
            ->assertOk()->assertDontSee('href="'.route('staff.gym-occupancy.index').'"', false)
            ->assertSee('data-gym-metric="occupancy">2', false);
        $this->get(route('staff.gym-occupancy.index'))->assertOk()->assertSee('Weekly Crowd Heatmap')
            ->assertSee('data-history-url="'.route('staff.gym-occupancy.history', ['days' => 30]).'"', false);
        $this->actingAs($user)->get(route('member.dashboard'))
            ->assertOk()->assertDontSee('href="'.route('member.gym-occupancy.index').'"', false)
            ->assertSee('data-gym-metric="occupancy">2', false);
        $this->get(route('member.gym-occupancy.index'))
            ->assertOk()->assertSee('Current occupancy')->assertDontSee('gym-weekly-chart', false)->assertDontSee('Today’s occupancy by hour')
            ->assertSee('Weekly Crowd Heatmap')
            ->assertSee('data-history-url="'.route('member.gym-occupancy.history', ['days' => 30]).'"', false)
            ->assertDontSee('Occupancy history')
            ->assertDontSee('Historical occupancy trend')->assertDontSee('Weekly occupancy patterns')
            ->assertDontSee('Recommended visit time')->assertDontSee('Manage capacity');
        $this->getJson(route('member.gym-occupancy.live', ['trend' => 1]))
            ->assertExactJson($snapshot->json())->assertDontSee('Private')->assertDontSee('member_id');
        $this->getJson(route('admin.gym-occupancy.history'))->assertForbidden();
        $this->getJson(route('member.gym-occupancy.history', ['days' => 14]))->assertUnprocessable();

        $visit->update(['check_out_at' => now()]);
        foreach ([5 => 'quiet', 2 => 'moderate', 1 => 'full', 0 => 'unconfigured'] as $capacity => $status) {
            DB::table('system_settings')->update(['setting_value' => (string) $capacity]);
            $this->getJson(route('member.gym-occupancy.live'))->assertOk()
                ->assertJsonPath('occupancy', 1)->assertJsonPath('status', $status);
        }
        DB::table('system_settings')->update(['setting_value' => 'invalid']);
        $this->getJson(route('member.gym-occupancy.live'))->assertOk()->assertJsonPath('percentage', null);
        DB::table('system_settings')->update(['setting_value' => '4']);
        $visit->update(['check_out_at' => null]);
        $third = $this->makeMember($this->makeUser('Member', 'third-visitor@example.test'), 'Third', 'Visitor', 'Active');
        $this->occupancyVisit($third, '2026-04-15 09:30');
        $this->getJson(route('member.gym-occupancy.live'))->assertOk()
            ->assertJsonPath('occupancy', 3)->assertJsonPath('status', 'busy')->assertJsonPath('available_slots', 1);
    }

    public function test_historical_occupancy_weights_overlap_and_only_uses_recorded_open_hours(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-15 10:00', 'Asia/Manila'));
        $admin = $this->makeUser('Admin', 'history-admin@example.test');
        $first = $this->makeMember($this->makeUser('Member', 'first@example.test'), 'First', 'Visitor', 'Active');
        $second = $this->makeMember($this->makeUser('Member', 'second@example.test'), 'Second', 'Visitor', 'Active');
        $this->occupancySchedule([1, 2, 3], '08:00:00', '11:00:00');
        DB::table('gym_closures')->insert([
            'title' => 'Maintenance', 'start_datetime' => '2026-04-14 00:00:00', 'end_datetime' => '2026-04-14 01:00:00',
            'closure_status' => 'Completed', 'created_by' => $admin->getKey(),
        ]);

        $this->actingAs($admin)->getJson(route('admin.gym-occupancy.history', ['days' => 90]))
            ->assertOk()->assertJsonPath('average', null)->assertJsonPath('highest', null)
            ->assertJsonPath('from', '2026-01-15')->assertJsonPath('hours.0.average', null);
        $this->occupancyVisit($first, '2026-04-13 08:00', '2026-04-13 08:30');
        $this->occupancyVisit($first, '2026-04-13 08:15', '2026-04-13 08:45');
        $this->occupancyVisit($second, '2026-04-13 08:30', '2026-04-13 09:30');
        $this->occupancyVisit($first, '2026-04-14 08:00', '2026-04-14 10:00');
        $this->occupancyVisit($second, '2026-04-14 07:00', '2026-04-14 09:00');
        $this->occupancyVisit($second, '2026-04-15 09:00'); // Today's data is not in completed days.

        $this->getJson(route('admin.gym-occupancy.history', ['days' => 7]))
            ->assertOk()->assertJsonPath('from', '2026-04-08')->assertJsonPath('through', '2026-04-14')
            ->assertJsonPath('highest', 2)->assertJsonPath('average', 0.6)
            ->assertJsonPath('hours.0.hour', 8)->assertJsonPath('hours.0.average', 1.3)
            ->assertJsonPath('hours.1.average', 0.8)->assertJsonPath('hours.2.average', 0)
            ->assertJsonPath('busiest_hour', 8)->assertJsonPath('least_busy_hour', 10)
            ->assertJsonPath('busiest_weekday', 1)->assertJsonPath('least_busy_weekday', 2)
            ->assertJsonPath('recommended.weekday', 1)->assertJsonPath('recommended.hour', 10)
            ->assertJsonPath('daily.0', ['date' => '2026-04-08', 'average' => null])
            ->assertJsonPath('daily.5', ['date' => '2026-04-13', 'average' => 0.6])
            ->assertJsonPath('heatmap.0.cells.2.average', 0)
            ->assertJsonPath('heatmap.1.cells.0.average', null)
            ->assertJsonPath('heatmap.2.cells.0.average', null)
            ->assertJsonPath('heatmap.2.cells.0.open', true);
        $this->getJson(route('admin.gym-occupancy.history'))->assertOk()->assertJsonPath('days', 30)
            ->assertJsonPath('from', '2026-03-16')->assertJsonPath('highest', 2);

        $third = $this->makeMember($this->makeUser('Member', 'third@example.test'), 'Third', 'Visitor', 'Active');
        foreach ([$first, $second, $third] as $visitor) {
            $this->occupancyVisit($visitor, '2026-01-19 09:00', '2026-01-19 10:00');
        }
        Carbon::setTestNow(now()->addMinute());
        $this->getJson(route('admin.gym-occupancy.history', ['days' => 90]))->assertOk()
            ->assertJsonPath('days', 90)->assertJsonPath('highest', 3);
    }

    private function occupancySchedule(array $weekdays, string $opening, string $closing): void
    {
        foreach ($weekdays as $day) {
            DB::table('operating_schedules')->insert([
                'day_of_week' => $day, 'opening_time' => $opening, 'closing_time' => $closing, 'is_open' => true,
            ]);
        }
    }

    private function occupancyVisit(Member $member, string $in, ?string $out = null): Attendance
    {
        return $member->attendances()->create([
            'attendance_source' => 'Staff-assisted',
            'check_in_at' => Carbon::parse($in, 'Asia/Manila')->utc(),
            'check_out_at' => $out === null ? null : Carbon::parse($out, 'Asia/Manila')->utc(),
        ]);
    }

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'first_name' => 'Test',
            'last_name' => $role,
            'email' => $email,
            'password' => Hash::make('dashboard-test-password'),
            'role' => $role,
            'account_status' => 'Active',
        ]);
    }

    private function makeMember(User $user, string $firstName, string $lastName, string $status): Member
    {
        return Member::create([
            'user_id' => $user->user_id,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone' => '555-0100',
            'member_status' => $status,
        ]);
    }

    private function makeMembership(
        Member $member,
        string $planName,
        string $startDate,
        string $endDate,
        string $status = 'Active',
    ): Membership {
        return Membership::create([
            'member_id' => $member->member_id,
            'plan_id' => 1,
            'plan_name_snapshot' => $planName,
            'plan_price_snapshot' => '100.00',
            'plan_duration_snapshot' => 30,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'membership_status' => $status,
        ]);
    }

    private function makePayment(Membership $membership, User $receiver, string $amount, Carbon $date): Payment
    {
        return Payment::create([
            'membership_id' => $membership->membership_id,
            'amount' => $amount,
            'payment_method' => 'Cash',
            'payment_date' => $date,
            'received_by' => $receiver->user_id,
        ]);
    }
}
