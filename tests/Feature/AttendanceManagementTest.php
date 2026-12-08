<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\GymClosure;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\OperatingSchedule;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase as BaseTestCase;

class AttendanceManagementTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('attendance_corrections');
        Schema::dropIfExists('attendance');
        Schema::dropIfExists('gym_closures');
        Schema::dropIfExists('operating_schedules');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('membership_plans');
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
            $table->string('rfid_uid', 20)->nullable()->unique();
            $table->timestamps();
        });

        $this->createActivityLogsTable();

        Schema::create('members', function (Blueprint $table): void {
            $table->bigIncrements('member_id');
            $table->unsignedBigInteger('user_id')->unique();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('phone', 30);
            $table->date('date_of_birth')->nullable();
            $table->string('member_status', 20);
            $table->string('rfid_uid', 20)->nullable()->unique();
            $table->timestamps();
            $table->foreign('user_id')->references('user_id')->on('users');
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
            $table->timestamps();
            $table->foreign('member_id')->references('member_id')->on('members');
            $table->foreign('plan_id')->references('plan_id')->on('membership_plans');
        });

        Schema::create('attendance', function (Blueprint $table): void {
            $table->bigIncrements('attendance_id');
            $table->unsignedBigInteger('member_id');
            $table->dateTime('check_in_at');
            $table->dateTime('check_out_at')->nullable();
            $table->string('attendance_source', 30);
            $table->timestamps();
            $table->foreign('member_id')->references('member_id')->on('members');
        });

        Schema::create('attendance_corrections', function (Blueprint $table): void {
            $table->bigIncrements('correction_id');
            $table->unsignedBigInteger('attendance_id');
            $table->unsignedBigInteger('corrected_by');
            $table->dateTime('original_check_in_at');
            $table->dateTime('corrected_check_in_at');
            $table->dateTime('original_check_out_at')->nullable();
            $table->dateTime('corrected_check_out_at')->nullable();
            $table->text('correction_reason');
            $table->dateTime('corrected_at');
            $table->foreign('attendance_id')->references('attendance_id')->on('attendance');
            $table->foreign('corrected_by')->references('user_id')->on('users');
        });

        Schema::create('system_settings', function (Blueprint $table): void {
            $table->bigIncrements('setting_id');
            $table->string('setting_key', 120)->unique();
            $table->text('setting_value')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->foreign('updated_by')->references('user_id')->on('users');
        });

        Schema::create('operating_schedules', function (Blueprint $table): void {
            $table->bigIncrements('schedule_id');
            $table->unsignedTinyInteger('day_of_week');
            $table->time('opening_time');
            $table->time('closing_time');
            $table->boolean('is_open')->default(true);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->foreign('updated_by')->references('user_id')->on('users');
        });

        Schema::create('gym_closures', function (Blueprint $table): void {
            $table->bigIncrements('closure_id');
            $table->string('title');
            $table->dateTime('start_datetime');
            $table->dateTime('end_datetime');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_can_assign_team_cards_that_open_both_readers_without_recording_member_attendance(): void
    {
        config(['rfid.device_token' => 'test-device-token']);
        $admin = $this->makeUser('Admin', 'actor@example.test');
        $member = $this->makeMember($this->makeUser('Member', 'rfid-member@example.test'));
        $member->rfid_uid = 'AA467283';
        $member->save();
        $account = [
            'first_name' => 'Rosa', 'last_name' => 'Reyes', 'email' => 'door-admin@example.test',
            'role' => 'Admin', 'password' => 'Gympass1',
        ];

        $this->actingAs($admin)->post(route('admin.settings.team-access.store'), $account + ['rfid_uid' => 'AA467283'])
            ->assertSessionHasErrors('rfid_uid');
        $this->post(route('admin.settings.team-access.store'), $account + ['rfid_uid' => 'da:e4:71:83'])
            ->assertSessionHasNoErrors();
        $doorAdmin = User::query()->where('email', $account['email'])->firstOrFail();
        $this->assertSame('DAE47183', $doorAdmin->rfid_uid);

        foreach (['ENTRY', 'EXIT'] as $reader) {
            $this->withToken('test-device-token')->postJson('/api/rfid/scans', ['reader' => $reader, 'uid' => 'DAE47183'])
                ->assertOk()->assertJsonPath('message', 'Admin access granted.');
        }
        $staffAccount = array_replace($account, [
            'email' => 'door-staff@example.test', 'role' => 'Staff', 'rfid_uid' => 'A1:B2:C3:D4',
        ]);
        $this->post(route('admin.settings.team-access.store'), $staffAccount)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => $staffAccount['email'], 'rfid_uid' => 'A1B2C3D4']);
        foreach (['ENTRY', 'EXIT'] as $reader) {
            $this->postJson('/api/rfid/scans', ['reader' => $reader, 'uid' => 'A1B2C3D4'])
                ->assertOk()->assertJsonPath('message', 'Staff access granted.');
        }
        $this->assertDatabaseCount('attendance', 0);

        $this->put(route('admin.settings.team-access.update', $doorAdmin), $account + [
            'account_status' => 'Disabled', 'rfid_uid' => 'DAE47183',
        ])->assertSessionHasNoErrors();
        foreach (['ENTRY', 'EXIT'] as $reader) {
            $this->postJson('/api/rfid/scans', ['reader' => $reader, 'uid' => 'DAE47183'])
                ->assertForbidden()->assertHeader('X-RFID-Result', 'account_deactivated');
        }
    }

    public function test_wireless_enrollment_returns_one_card_to_its_requester_without_recording_attendance(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-28 10:00', 'Asia/Manila'));
        config(['rfid.device_token' => 'test-device-token']);
        $admin = $this->makeUser('Admin', 'enroll-admin@example.test');
        $staff = $this->makeUser('Staff', 'enroll-staff@example.test');
        $user = $this->makeUser('Member', 'enroll-member@example.test');
        $member = $this->makeMember($user);
        $member->rfid_uid = 'AA467283';
        $member->save();
        OperatingSchedule::query()->create([
            'day_of_week' => 6, 'opening_time' => '08:00:00', 'closing_time' => '22:00:00', 'is_open' => true,
        ]);
        $adminStart = route('admin.rfid-enrollments.store');
        $staffStart = route('staff.rfid-enrollments.store');
        $payload = ['reader' => 'ENTRY', 'uid' => '99913F14'];
        $device = ['Authorization' => 'Bearer test-device-token'];

        $this->postJson($adminStart)->assertUnauthorized();
        $this->actingAs($user)->postJson($staffStart)->assertForbidden();

        $url = $this->actingAs($admin)->postJson($adminStart)->assertCreated()->json('url');
        $this->getJson($url)->assertOk()->assertExactJson(['status' => 'waiting']);
        $this->actingAs($staff)->postJson($staffStart)->assertConflict();
        $staffUrl = str_replace('/admin/', '/staff/', $url);
        $this->getJson($staffUrl)->assertNotFound();
        $this->deleteJson($staffUrl)->assertNoContent();

        $this->postJson('/api/rfid/scans', $payload)->assertUnauthorized();
        $this->postJson('/api/rfid/scans', ['reader' => 'ENTRY', 'uid' => $member->rfid_uid], $device)->assertOk();
        $this->assertDatabaseCount('attendance', 1);
        $this->actingAs($admin)->getJson($url)->assertOk()->assertExactJson(['status' => 'waiting']);

        $this->postJson('/api/rfid/scans', $payload, $device)->assertAccepted()
            ->assertHeader('X-RFID-Result', 'enrollment_captured');
        $this->assertDatabaseCount('attendance', 1);
        $this->actingAs($staff);
        $this->getJson($staffUrl)->assertNotFound();
        $this->actingAs($admin)->getJson($url)->assertOk()
            ->assertExactJson(['status' => 'captured', 'uid' => '99913F14']);
        $this->postJson('/api/rfid/scans', $payload, $device)->assertNotFound();

        $nextUrl = $this->actingAs($staff)->postJson($staffStart)->assertCreated()->json('url');
        $this->deleteJson($nextUrl)->assertNoContent();
        $this->postJson('/api/rfid/scans', ['reader' => 'ENTRY', 'uid' => '99913F14'], $device)
            ->assertNotFound()->assertHeader('X-RFID-Result', 'card_not_registered');

        $expiring = $this->postJson($staffStart)->assertCreated()->json('url');
        Carbon::setTestNow(now()->addSeconds(26));
        $this->getJson($expiring)->assertOk()->assertExactJson(['status' => 'expired']);
        $this->postJson($staffStart)->assertCreated();
    }

    public function test_rfid_setup_uses_the_configured_https_attendance_endpoint(): void
    {
        config(['app.url' => 'https://gym.example.test']);
        $admin = $this->makeUser('Admin', 'rfid-setup-admin@example.test');

        $this->actingAs($admin)->get(route('admin.settings.rfid-device'))->assertOk()
            ->assertSee('data-attendance-endpoint="https://gym.example.test/api/rfid/scans"', false);
    }

    public function test_rfid_entry_and_exit_record_one_visit_for_a_registered_card(): void
    {
        Carbon::setTestNow('2026-11-27 16:10:00');
        config(['rfid.device_token' => 'test-device-token']);
        OperatingSchedule::query()->create([
            'day_of_week' => 6, 'opening_time' => '00:00:00', 'closing_time' => '22:00:00', 'is_open' => true,
        ]);
        $member = $this->makeMember($this->makeUser('Member', 'rfid@example.test'));
        $member->first_name = 'John Bryan';
        $member->rfid_uid = 'AA467283';
        $member->save();

        $entry = ['reader' => 'ENTRY', 'uid' => 'AA467283'];
        $exit = ['reader' => 'EXIT', 'uid' => 'AA467283'];
        $this->getJson('/api/rfid/health')->assertUnauthorized();
        $this->getJson('/api/rfid/health', ['Authorization' => 'Bearer test-device-token'])
            ->assertOk()->assertJsonPath('ready', true);
        $this->postJson('/api/rfid/scans', $entry)->assertUnauthorized();
        $this->withToken('test-device-token')->postJson('/api/rfid/scans', [
            'reader' => 'ENTRY', 'uid' => '99913F14',
        ])->assertNotFound()->assertHeader('X-RFID-Result', 'card_not_registered');

        $expired = $this->makeMember(
            $this->makeUser('Member', 'expired-rfid@example.test'),
            startDate: '2026-11-01',
            endDate: '2026-11-27',
        );
        $expired->rfid_uid = '99913F14';
        $expired->save();
        $this->postJson('/api/rfid/scans', ['reader' => 'ENTRY', 'uid' => $expired->rfid_uid])
            ->assertUnprocessable()
            ->assertHeader('X-RFID-Result', 'membership_expired');

        $withoutMembership = $this->makeMember($this->makeUser('Member', 'no-membership-rfid@example.test'));
        $withoutMembership->memberships()->delete();
        $withoutMembership->rfid_uid = 'BB467283';
        $withoutMembership->save();
        $this->postJson('/api/rfid/scans', ['reader' => 'ENTRY', 'uid' => $withoutMembership->rfid_uid])
            ->assertUnprocessable()
            ->assertHeader('X-RFID-Result', 'no_active_membership');
        $this->assertDatabaseCount('attendance', 0);

        $this->actingAs($this->makeUser('Admin', 'attendance-admin@example.test'));
        $filteredPage = route('admin.attendance.index', ['source' => 'RFID', 'date_from' => '2026-11-28']);
        $revision = $this->get($filteredPage)->assertOk()->viewData('revision');
        $this->getJson($filteredPage, ['X-Attendance-Revision' => $revision])->assertNoContent();
        $liveUrl = route('admin.gym-occupancy.live');
        $liveBeforeEntry = $this->getJson($liveUrl, ['X-Occupancy-Revision' => 'initial'])
            ->assertOk()->assertJsonPath('occupancy', 0);

        $this->postJson('/api/rfid/scans', $exit)->assertUnprocessable();
        $id = $this->postJson('/api/rfid/scans', $entry)->assertOk()
            ->assertHeader('X-RFID-Welcome-Name', 'JOHN')->json('attendance_id');
        $this->postJson('/api/rfid/scans', $entry)->assertUnprocessable();
        $checkedIn = $this->getJson($filteredPage, ['X-Attendance-Revision' => $revision])
            ->assertOk()->assertJsonPath('occupancy.occupancy', 1);
        $this->assertStringContainsString('1 session found', $checkedIn->json('records'));
        $this->assertStringContainsString('>Open</span>', $checkedIn->json('records'));
        $this->getJson($filteredPage, ['X-Attendance-Revision' => $checkedIn->json('revision')])->assertNoContent();
        $liveAfterEntry = $this->getJson($liveUrl, ['X-Occupancy-Revision' => $liveBeforeEntry->headers->get('X-Occupancy-Revision')])
            ->assertOk()->assertJsonPath('occupancy', 1);
        $liveRevision = $liveAfterEntry->headers->get('X-Occupancy-Revision');
        $this->getJson($liveUrl, ['X-Occupancy-Revision' => $liveRevision])
            ->assertNoContent()->assertHeader('X-Occupancy-Checked-At', '2026-11-28T00:10:00+08:00');

        $this->get('/admin/attendance?source=RFID&date_from=2026-11-28&date_to=2026-11-28', ['X-Attendance-Records' => '1'])
            ->assertOk()
            ->assertSee('Nov 28, 2026 12:10 AM')
            ->assertSee('data-session-count="1 session found"', false)
            ->assertSee('>Open</span>', false)
            ->assertDontSee('Current occupancy');

        $member->user->update(['account_status' => 'Disabled']);
        $this->postJson('/api/rfid/scans', $entry)
            ->assertUnprocessable()->assertHeader('X-RFID-Result', 'account_deactivated');
        $this->postJson('/api/rfid/scans', $exit)->assertOk()->assertJsonPath('attendance_id', $id);
        $this->postJson('/api/rfid/scans', $exit)->assertUnprocessable();
        $checkedOut = $this->getJson($filteredPage, ['X-Attendance-Revision' => $checkedIn->json('revision')])
            ->assertOk()->assertJsonPath('occupancy.occupancy', 0);
        $this->assertStringContainsString('>Closed</span>', $checkedOut->json('records'));
        $this->getJson($liveUrl, ['X-Occupancy-Revision' => $liveRevision])
            ->assertOk()->assertJsonPath('occupancy', 0);

        $this->get('/admin/attendance?source=RFID', ['X-Attendance-Records' => '1'])
            ->assertOk()
            ->assertSee('>Closed</span>', false)
            ->assertDontSee('>Open</span>', false);

        $this->assertDatabaseCount('attendance', 1);
        $attendance = Attendance::findOrFail($id);
        $this->assertSame('RFID', $attendance->attendance_source);
        $this->assertNotNull($attendance->check_out_at);
    }

    public function test_rfid_display_reports_reopening_and_blocks_member_entry_while_closed(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-27 21:59:00', 'UTC'));
        config(['rfid.device_token' => 'test-device-token']);
        $member = $this->makeMember($this->makeUser('Member', 'closed-hours@example.test'));
        $member->rfid_uid = 'AA467283';
        $member->save();
        $entry = ['reader' => 'ENTRY', 'uid' => $member->rfid_uid];
        $exit = ['reader' => 'EXIT', 'uid' => $member->rfid_uid];
        $header = 'X-RFID-Gym-Display';
        $this->withToken('test-device-token')->getJson('/api/rfid/health')
            ->assertOk()->assertHeader($header, 'CHECK GYM|SCHEDULE')->assertHeader('Cache-Control', 'no-store, private');

        foreach ([6, 7, 1] as $weekday) {
            OperatingSchedule::query()->create([
                'day_of_week' => $weekday, 'opening_time' => '06:00:00', 'closing_time' => '22:00:00', 'is_open' => true,
            ]);
        }
        $this->getJson('/api/rfid/health')->assertOk()->assertHeader($header, 'OPENS AT|6:00 AM');
        $this->postJson('/api/rfid/scans', $entry)->assertForbidden()
            ->assertHeader('X-RFID-Result', 'gym_closed')->assertHeader($header, 'OPENS AT|6:00 AM');
        $this->postJson('/api/rfid/scans', ['reader' => 'ENTRY', 'uid' => '99913F14'])
            ->assertNotFound()->assertHeader($header, 'OPENS AT|6:00 AM');
        $this->assertDatabaseCount('attendance', 0);

        $member->user->update(['account_status' => 'Disabled']);
        $this->postJson('/api/rfid/scans', $entry)->assertUnprocessable()
            ->assertHeader('X-RFID-Result', 'account_deactivated')->assertHeader($header, 'OPENS AT|6:00 AM');
        $member->user->update(['account_status' => 'Active']);

        Carbon::setTestNow(Carbon::parse('2026-11-27 22:00:00', 'UTC'));
        $this->getJson('/api/rfid/health')->assertOk()->assertHeader($header, 'OPEN');
        $this->postJson('/api/rfid/scans', $entry)->assertOk()->assertHeader($header, 'OPEN');

        Carbon::setTestNow(Carbon::parse('2026-11-28 14:00:00', 'UTC'));
        $this->getJson('/api/rfid/health')->assertOk()->assertHeader($header, 'TOMORROW|6:00 AM');
        GymClosure::query()->create([
            'title' => 'Sunday closure',
            'start_datetime' => '2026-11-28 22:00:00',
            'end_datetime' => '2026-11-29 16:00:00',
        ]);
        $this->getJson('/api/rfid/health')->assertOk()->assertHeader($header, 'OPENS NOV 30|6:00 AM');
        Carbon::setTestNow(Carbon::parse('2026-11-28 23:00:00', 'UTC'));
        $this->postJson('/api/rfid/scans', $entry)->assertForbidden()->assertHeader($header, 'TOMORROW|6:00 AM');
        $this->postJson('/api/rfid/scans', $exit)->assertOk();
        $this->assertNotNull(Attendance::query()->sole()->check_out_at);
    }

    public function test_attendance_pagination_uses_bootstrap_controls_and_keeps_active_filters(): void
    {
        $member = $this->makeMember($this->makeUser('Member', 'pagination-member@example.test'));
        $checkIn = now()->subDays(20);

        for ($day = 0; $day < 16; $day++) {
            $date = $checkIn->copy()->addDays($day);
            $this->makeAttendance($member, $date, $date->copy()->addHour());
        }
        $this->makeAttendance($member);

        $this->actingAs($this->makeUser('Admin', 'pagination-admin@example.test'));
        $firstPage = route('admin.attendance.index', ['status' => 'closed']);
        $secondPage = route('admin.attendance.index', ['status' => 'closed', 'page' => 2]);

        $this->get($firstPage)
            ->assertOk()
            ->assertSee('class="page-link" href="'.e($secondPage).'" rel="next"', false)
            ->assertSee('aria-current="page"><span class="page-link">1</span>', false);

        $this->get($secondPage, ['X-Attendance-Records' => '1'])
            ->assertOk()
            ->assertSee('data-session-count="16 sessions found"', false)
            ->assertSee('class="page-link" href="'.e($firstPage.'&page=1').'" rel="prev"', false)
            ->assertSee('aria-current="page"><span class="page-link">2</span>', false)
            ->assertDontSee('<svg', false);
    }

    public function test_member_can_check_in_and_out_and_only_sees_own_history(): void
    {
        Carbon::setTestNow('2026-04-15 09:00:00');
        $memberUser = $this->makeUser('Member', 'member@example.test');
        $member = $this->makeMember($memberUser);
        $otherMember = $this->makeMember($this->makeUser('Member', 'other@example.test'));
        $otherAttendance = $this->makeAttendance($otherMember);

        $this->actingAs($memberUser)
            ->get(route('member.attendance.index'))
            ->assertOk()
            ->assertSee('Check in')
            ->assertDontSee('other@example.test');

        $this->post(route('member.attendance.check-in'))
            ->assertRedirect(route('member.attendance.index'));

        $attendance = Attendance::query()->where('member_id', $member->member_id)->firstOrFail();
        $this->assertSame('Member self-service', $attendance->attendance_source);
        $this->assertNull($attendance->check_out_at);

        $this->getJson(route('member.attendance.occupancy'))
            ->assertOk()
            ->assertExactJson(['occupancy' => 2]);
        $this->getJson(route('member.gym-occupancy.live'))->assertOk()->assertJsonPath('occupancy', 2);

        $this->from(route('member.attendance.index'))
            ->post(route('member.attendance.check-in'))
            ->assertRedirect(route('member.attendance.index'))
            ->assertSessionHasErrors('attendance');

        $this->post(route('member.attendance.check-out', $otherAttendance))->assertNotFound();

        Carbon::setTestNow('2026-04-15 09:05:00');
        $this->post(route('member.attendance.check-out', $attendance))
            ->assertRedirect(route('member.attendance.index'));

        $this->assertNotNull($attendance->fresh()->check_out_at);
        $this->getJson(route('member.attendance.occupancy'))->assertOk()->assertExactJson(['occupancy' => 1]);
        $this->getJson(route('member.gym-occupancy.live'))->assertOk()->assertJsonPath('occupancy', 1);
        $this->get(route('member.attendance.index'))
            ->assertOk()
            ->assertSee('Member self-service');
        $this->get('/member/attendance/'.$attendance->attendance_id.'/edit')->assertNotFound();
        $this->get(route('member.activity-logs.index'))->assertOk()
            ->assertSeeTextInOrder([
                'Checked out',
                'Checked out at Apr 15, 2026 5:05 PM PHT.',
                'Checked in',
                'Checked in at: Apr 15, 2026 5:00 PM PHT',
            ])
            ->assertSeeText('Apr 15, 2026 5:05 PM')
            ->assertViewHas('activities', fn ($activities) => $activities->total() === 2);
    }

    public function test_check_in_validates_account_and_membership_and_does_not_block_at_capacity(): void
    {
        Carbon::setTestNow('2026-04-15 09:00:00');
        $staff = $this->makeUser('Staff', 'staff@example.test');
        $admin = $this->makeUser('Admin', 'admin@example.test');
        $firstMember = $this->makeMember($this->makeUser('Member', 'first@example.test'));
        $secondMemberUser = $this->makeUser('Member', 'second@example.test');
        $secondMember = $this->makeMember($secondMemberUser);
        $this->makeMember($this->makeUser('Member', 'inactive@example.test'), 'Inactive');

        $this->actingAs($staff)
            ->get(route('staff.attendance.check-in.create'))
            ->assertOk()
            ->assertSee('Staff-assisted check-in');

        $this->actingAs($staff)
            ->post(route('staff.attendance.check-in'), ['member_id' => $firstMember->member_id])
            ->assertRedirect(route('staff.attendance.index'));
        $staffAttendance = Attendance::query()->where('member_id', $firstMember->member_id)->firstOrFail();
        $this->assertSame('Staff-assisted', $staffAttendance->attendance_source);

        $this->actingAs($admin)
            ->put(route('admin.attendance.capacity.update'), ['maximum_capacity' => 1])
            ->assertRedirect(route('admin.attendance.index'));
        $this->get(route('admin.attendance.index'))
            ->assertOk()
            ->assertSee('Save capacity')
            ->assertSee('At capacity. Valid check-ins are still allowed.');

        $this->actingAs($staff)
            ->get(route('staff.attendance.occupancy'))
            ->assertOk()
            ->assertJson([
                'occupancy' => 1,
                'maximum_capacity' => 1,
                'at_capacity' => true,
            ]);
        $this->actingAs($secondMemberUser)
            ->post(route('member.attendance.check-in'))
            ->assertRedirect(route('member.attendance.index'));

        $this->assertDatabaseCount('attendance', 2);
        $this->actingAs($staff)
            ->get(route('staff.attendance.occupancy'))
            ->assertJson([
                'occupancy' => 2,
                'maximum_capacity' => 1,
                'at_capacity' => true,
            ]);
        $this->get(route('staff.attendance.index', ['status' => 'open']))
            ->assertOk()
            ->assertSee('2 sessions found')
            ->assertSee('Over capacity. Valid check-ins are still allowed.')
            ->assertSee(route('staff.attendance.check-out', $staffAttendance))
            ->assertDontSee('Save capacity');

        $this->post(route('staff.attendance.check-out', $staffAttendance))
            ->assertRedirect(route('staff.attendance.index'));
        $this->assertNotNull($staffAttendance->fresh()->check_out_at);

        $inactive = Member::query()->where('member_status', 'Inactive')->firstOrFail();
        $this->post(route('staff.attendance.check-in'), ['member_id' => $inactive->member_id])
            ->assertSessionHasErrors('member_id');

        $inactiveAccount = $this->makeMember(
            $this->makeUser('Member', 'inactive-account@example.test'),
            accountStatus: 'Inactive',
        );
        $this->post(route('staff.attendance.check-in'), ['member_id' => $inactiveAccount->member_id])
            ->assertSessionHasErrors('member_id');

        $expiredMembership = $this->makeMember(
            $this->makeUser('Member', 'expired@example.test'),
            endDate: today()->subDay()->toDateString(),
        );
        $this->post(route('staff.attendance.check-in'), ['member_id' => $expiredMembership->member_id])
            ->assertSessionHasErrors('member_id');

        $inactiveMembership = $this->makeMember(
            $this->makeUser('Member', 'inactive-membership@example.test'),
            membershipStatus: 'Inactive',
        );
        $this->post(route('staff.attendance.check-in'), ['member_id' => $inactiveMembership->member_id])
            ->assertSessionHasErrors('member_id');

        $this->actingAs($this->makeUser('Admin', 'invalid-capacity@example.test'));
        $this->put(route('admin.attendance.capacity.update'), ['maximum_capacity' => 0])
            ->assertSessionHasErrors('maximum_capacity');

        $this->actingAs($staff)
            ->put(route('admin.attendance.capacity.update'), ['maximum_capacity' => 10])
            ->assertForbidden();
    }

    public function test_admin_and_staff_corrections_preserve_original_values_with_reason(): void
    {
        Carbon::setTestNow('2026-04-15 12:00:00');
        $admin = $this->makeUser('Admin', 'admin@example.test');
        $staff = $this->makeUser('Staff', 'staff@example.test');
        $member = $this->makeMember($this->makeUser('Member', 'member@example.test'));
        $attendance = $this->makeAttendance(
            $member,
            checkInAt: Carbon::parse('2026-04-15 08:00:00'),
            checkOutAt: Carbon::parse('2026-04-15 11:00:00'),
        );

        $this->actingAs($staff)
            ->get(route('staff.attendance.edit', $attendance))
            ->assertOk()
            ->assertSee('Correction history');

        $this->put(route('staff.attendance.update', $attendance), [
            'check_in_at' => '2026-04-15T16:10',
            'check_out_at' => '2026-04-15T19:05',
            'correction_reason' => 'Corrected from the sign-in log',
        ])->assertRedirect(route('staff.attendance.index'));

        $this->assertSame('2026-04-15 08:10:00', $attendance->fresh()->check_in_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-04-15 11:05:00', $attendance->fresh()->check_out_at->format('Y-m-d H:i:s'));
        $this->assertDatabaseHas('attendance_corrections', [
            'attendance_id' => $attendance->attendance_id,
            'corrected_by' => $staff->user_id,
            'original_check_in_at' => '2026-04-15 08:00:00',
            'corrected_check_in_at' => '2026-04-15 08:10:00',
            'original_check_out_at' => '2026-04-15 11:00:00',
            'corrected_check_out_at' => '2026-04-15 11:05:00',
            'correction_reason' => 'Corrected from the sign-in log',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.attendance.index', ['search' => 'member@example.test', 'status' => 'closed']))
            ->assertOk()
            ->assertSee('member@example.test')
            ->assertSee('data-attendance-revision=', false);

        $this->put(route('admin.attendance.update', $attendance), [
            'check_in_at' => '2026-04-15T10:00',
            'check_out_at' => '2026-04-15T09:00',
            'correction_reason' => 'Invalid time order',
        ])->assertSessionHasErrors('check_out_at');

        $this->assertDatabaseCount('attendance_corrections', 1);

        $this->makeAttendance($member, checkInAt: Carbon::parse('2026-04-15 11:30:00'));
        $this->put(route('admin.attendance.update', $attendance), [
            'check_in_at' => '2026-04-15T08:10',
            'check_out_at' => '',
            'correction_reason' => 'Do not create a second open session',
        ])->assertSessionHasErrors('check_out_at');
        $this->assertDatabaseCount('attendance_corrections', 1);
    }

    public function test_auto_close_uses_configured_closing_time(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-15 17:30:00', 'Asia/Manila'));
        $member = $this->makeMember($this->makeUser('Member', 'member@example.test'));
        $attendance = $this->makeAttendance($member, checkInAt: now());
        OperatingSchedule::query()->create([
            'day_of_week' => now()->dayOfWeekIso,
            'opening_time' => '06:00:00',
            'closing_time' => '18:00:00',
            'is_open' => true,
        ]);

        $this->actingAs($this->makeUser('Staff', 'staff@example.test'));
        $attendancePage = route('staff.attendance.index');
        $revision = $this->get($attendancePage)->assertOk()->viewData('revision');

        Carbon::setTestNow(Carbon::parse('2026-04-15 18:00:00', 'Asia/Manila'));
        $atClosing = $this->getJson($attendancePage, ['X-Attendance-Revision' => $revision])
            ->assertOk()->assertJsonPath('occupancy.occupancy', 0);
        $this->assertStringContainsString('>Open</span>', $atClosing->json('records'));

        $this->artisan('attendance:auto-close')
            ->expectsOutput('Closed 1 attendance session(s).')
            ->assertSuccessful();

        $this->assertSame('2026-04-15 10:00:00', $attendance->fresh()->check_out_at->format('Y-m-d H:i:s'));
        $autoClosed = $this->getJson($attendancePage, ['X-Attendance-Revision' => $atClosing->json('revision')])
            ->assertOk()->assertJsonPath('occupancy.occupancy', 0);
        $this->assertStringContainsString('>Closed</span>', $autoClosed->json('records'));
        $this->artisan('attendance:auto-close')
            ->expectsOutput('Closed 0 attendance session(s).')
            ->assertSuccessful();
    }

    private function makeUser(string $role, string $email, string $status = 'Active'): User
    {
        return User::query()->create([
            'first_name' => ucfirst($role),
            'last_name' => 'Test',
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'account_status' => $status,
        ]);
    }

    private function makeMember(
        User $user,
        string $memberStatus = 'Active',
        string $accountStatus = 'Active',
        string $membershipStatus = 'Active',
        ?string $startDate = null,
        ?string $endDate = null,
    ): Member {
        if ($user->account_status !== $accountStatus) {
            $user->account_status = $accountStatus;
            $user->save();
        }

        $member = Member::query()->create([
            'user_id' => $user->user_id,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'phone' => '555-0100',
            'member_status' => $memberStatus,
        ]);
        $plan = MembershipPlan::query()->create([
            'plan_name' => 'Plan '.$member->member_id,
            'description' => null,
            'duration_days' => 30,
            'price' => '100.00',
            'plan_status' => 'Active',
        ]);

        Membership::query()->create([
            'member_id' => $member->member_id,
            'plan_id' => $plan->plan_id,
            'plan_name_snapshot' => $plan->plan_name,
            'plan_price_snapshot' => $plan->price,
            'plan_duration_snapshot' => $plan->duration_days,
            'start_date' => $startDate ?? today()->subDays(1)->toDateString(),
            'end_date' => $endDate ?? today()->addDays(30)->toDateString(),
            'membership_status' => $membershipStatus,
        ]);

        return $member;
    }

    private function makeAttendance(
        Member $member,
        ?Carbon $checkInAt = null,
        ?Carbon $checkOutAt = null,
    ): Attendance {
        return Attendance::query()->create([
            'member_id' => $member->member_id,
            'check_in_at' => $checkInAt ?? now()->subHour(),
            'check_out_at' => $checkOutAt,
            'attendance_source' => 'Staff-assisted',
        ]);
    }
}
