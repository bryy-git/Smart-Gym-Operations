<?php

namespace Tests\Feature;

use App\Jobs\DeliverNotificationEmail;
use App\Models\Concern;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class ConcernManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Queue::fake();

        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('user_id');
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role');
            $table->string('account_status');
            $table->timestamps();
        });
        $this->createActivityLogsTable();

        Schema::create('members', function (Blueprint $table): void {
            $table->bigIncrements('member_id');
            $table->unsignedBigInteger('user_id');
            $table->string('first_name');
            $table->string('last_name');
        });
        Schema::create('attendance', function (Blueprint $table): void {
            $table->bigIncrements('attendance_id');
            $table->unsignedBigInteger('member_id');
            $table->dateTime('check_in_at');
        });
        Schema::create('memberships', function (Blueprint $table): void {
            $table->bigIncrements('membership_id');
            $table->unsignedBigInteger('member_id');
        });
        Schema::create('payments', function (Blueprint $table): void {
            $table->bigIncrements('payment_id');
            $table->unsignedBigInteger('membership_id');
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->bigIncrements('notification_id');
            $table->unsignedBigInteger('user_id');
            $table->string('notification_type');
            $table->string('title');
            $table->text('message');
            $table->unsignedBigInteger('related_record_id')->nullable();
            $table->boolean('is_read');
            $table->dateTime('created_at');
        });
        Schema::create('notification_deliveries', function (Blueprint $table): void {
            $table->bigIncrements('delivery_id');
            $table->unsignedBigInteger('notification_id');
            $table->string('delivery_channel');
            $table->string('delivery_status');
            $table->dateTime('sent_at')->nullable();
        });

        (require database_path('migrations/2026_12_03_000000_create_concerns_tables.php'))->up();
    }

    public function test_staff_can_resolve_a_concern_and_its_owner_can_rate_it_once(): void
    {
        $member = $this->user('Member');
        $staff = $this->user('Staff');
        $admin = $this->user('Admin');
        $this->actingAs($member)->get(route('member.concerns.create'))->assertOk();
        $this->post(route('member.concerns.store'), [
            'category' => 'Equipment', 'subject' => 'Loose treadmill belt', 'description' => 'The belt slips while walking.',
        ])->assertRedirect();
        $concern = Concern::query()->sole();
        $memberUrl = route('member.concerns.show', $concern);

        $this->get(route('member.concerns.index'))->assertOk()->assertSeeText('Loose treadmill belt')
            ->assertDontSeeText('Rate experience')->assertDontSeeText('Overall average rating');
        $this->get($memberUrl)->assertOk()->assertDontSeeText('Rate your experience');
        $this->from($memberUrl)->post(route('member.concerns.rate', $concern), ['rating' => 4])
            ->assertSessionHasErrors('rating');

        $this->actingAs($staff)->get(route('staff.concerns.index', ['status' => 'Open']))
            ->assertOk()->assertSeeText('Loose treadmill belt')->assertSeeText('No ratings yet.');
        $this->get(route('staff.concerns.show', $concern))->assertOk()->assertSeeText('Save update');
        $this->patch(route('staff.concerns.update', $concern), ['status' => 'In Progress', 'message' => 'We are checking the treadmill.'])
            ->assertRedirect(route('staff.concerns.show', $concern));
        $this->assertSame($staff->user_id, $concern->fresh()->assigned_to);

        $this->actingAs($member)->post(route('member.concerns.reply', $concern), ['message' => 'It is the treadmill near the door.'])
            ->assertRedirect($memberUrl);
        $this->actingAs($staff)->patch(route('staff.concerns.update', $concern), ['status' => 'Resolved', 'message' => 'The belt has been tightened.'])
            ->assertRedirect();
        $this->assertNotNull($concern->fresh()->resolved_at);
        $this->assertDatabaseCount('concern_replies', 3);
        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $member->user_id, 'notification_type' => 'Concern update', 'related_record_id' => $concern->getKey(),
        ]);
        Queue::assertPushed(DeliverNotificationEmail::class, 2);

        $this->actingAs($member)->get(route('member.concerns.index'))->assertOk()
            ->assertSee($memberUrl.'#concern-experience')->assertSeeText('Rate experience');
        $this->get(route('member.notifications.open', $member->notifications()->latest('notification_id')->firstOrFail()))
            ->assertRedirect($memberUrl);
        $this->get($memberUrl)->assertOk()
            ->assertSeeText('Rate your experience')->assertSeeText('The belt has been tightened.')
            ->assertDontSeeText('Send reply');
        $this->from($memberUrl)->post(route('member.concerns.rate', $concern), ['rating' => 6])->assertSessionHasErrors('rating');
        $this->post(route('member.concerns.rate', $concern), ['rating' => 5, 'feedback' => 'Quick and helpful.'])
            ->assertRedirect($memberUrl)->assertSessionHas('success');
        $this->from($memberUrl)->post(route('member.concerns.rate', $concern), ['rating' => 2])->assertSessionHasErrors('rating');
        $this->from($memberUrl)->post(route('member.concerns.reply', $concern), ['message' => 'Late reply'])->assertSessionHasErrors('message');
        $this->assertSame(5, $concern->fresh()->rating);

        $this->get(route('member.concerns.index'))->assertOk()->assertSeeText('5 / 5')->assertDontSeeText('Rate experience');
        $this->get(route('member.activity-logs.index'))->assertOk()
            ->assertSeeTextInOrder(['Concern rated', 'Concern reply sent', 'Concern submitted'])
            ->assertDontSeeText('Concern marked Resolved')
            ->assertDontSeeText('Quick and helpful.')
            ->assertViewHas('activities', fn ($activities) => $activities->total() === 3);

        $concern->fresh()->replicate()->forceFill(['rating' => 2, 'category' => 'Other'])->save();
        $concern->fresh()->replicate()->forceFill(['rating' => null, 'feedback' => null, 'rated_at' => null])->save();

        $this->actingAs($staff)->get(route('staff.concerns.index'))->assertOk()
            ->assertSeeText('Overall average rating')->assertSeeText('3.50 / 5')->assertSeeText('2 ratings');
        $this->actingAs($admin)->get(route('admin.concerns.index', ['status' => 'Resolved', 'category' => 'Equipment']))
            ->assertOk()->assertSeeText('3.50 / 5')->assertSeeText('5 / 5');
        $this->get(route('admin.concerns.show', $concern))->assertOk()->assertSeeText('5 out of 5 stars')->assertSeeText('Quick and helpful.');
        $this->post(route('member.concerns.rate', $concern), ['rating' => 3])->assertForbidden();
        $this->from(route('admin.concerns.show', $concern))
            ->patch(route('admin.concerns.update', $concern), ['status' => 'Open'])->assertSessionHasErrors('status');
    }

    public function test_members_cannot_access_others_concerns_or_link_their_records(): void
    {
        $owner = $this->user('Member');
        $other = $this->user('Member');
        $memberId = $owner->member()->firstOrFail()->member_id;
        $attendanceId = DB::table('attendance')->insertGetId(['member_id' => $memberId, 'check_in_at' => '2026-12-02 10:00:00']);
        $membershipId = DB::table('memberships')->insertGetId(['member_id' => $memberId]);
        $paymentId = DB::table('payments')->insertGetId(['membership_id' => $membershipId]);

        $this->actingAs($owner)->get(route('member.concerns.create', ['category' => 'Attendance', 'attendance_id' => $attendanceId]))
            ->assertOk()->assertSeeText('Linked visit');
        $this->post(route('member.concerns.store'), [
            'category' => 'Attendance', 'attendance_id' => $attendanceId, 'subject' => 'Private visit', 'description' => 'Please review my visit.',
        ])->assertRedirect();
        $concern = Concern::query()->sole();
        $this->get(route('member.concerns.show', $concern))->assertOk()->assertSeeText('Linked visit');
        $this->get(route('member.concerns.create', ['category' => 'Payment', 'payment_id' => $paymentId]))
            ->assertOk()->assertSeeText('Linked receipt #');

        $this->actingAs($other)->get(route('member.concerns.index'))->assertOk()->assertDontSeeText('Private visit');
        $this->get(route('member.concerns.show', $concern))->assertNotFound();
        $this->get(route('staff.concerns.show', $concern))->assertForbidden();
        $this->post(route('member.concerns.reply', $concern), ['message' => 'Test'])->assertNotFound();
        $this->post(route('member.concerns.rate', $concern), ['rating' => 5])->assertNotFound();
        $this->get(route('member.concerns.create', ['category' => 'Attendance', 'attendance_id' => $attendanceId]))->assertNotFound();
        $this->post(route('member.concerns.store'), [
            'category' => 'Payment', 'payment_id' => $paymentId, 'subject' => 'Invalid record', 'description' => 'Link a different member payment.',
        ])->assertNotFound();
        $this->assertDatabaseCount('concerns', 1);
    }

    public function test_activity_log_only_shows_member_visible_records_belonging_to_the_signed_in_member(): void
    {
        $owner = $this->user('Member');
        $other = $this->user('Member');
        $admin = $this->user('Admin');
        $logs = route('member.activity-logs.index');
        $this->get($logs)->assertRedirect('/login');

        $this->actingAs($owner)->post(route('member.concerns.store'), [
            'category' => 'Other', 'subject' => 'Test issue', 'description' => 'Member concern content',
        ])->assertRedirect();

        DB::table('activity_logs')->insert([
            'user_id' => $owner->user_id,
            'action' => 'Internal activity',
            'affected_entity' => 'Settings',
            'created_at' => now(),
        ]);

        $this->get($logs)->assertOk()->assertSeeText('My Activity Logs')->assertSeeText('Concern submitted')
            ->assertSee('<option value="Concern"', false)
            ->assertDontSee('<option value="Settings"', false)
            ->assertDontSeeText('Internal activity')
            ->assertDontSeeText('Member concern content');
        $this->actingAs($other)->get(route('member.activity-logs.index', ['user_id' => $owner->user_id, 'search' => 'Concern submitted']))
            ->assertOk()->assertSeeText('No activity matches these filters.')
            ->assertDontSee('<option value="Concern"', false)
            ->assertViewHas('activities', fn ($activities) => $activities->total() === 0);
        $this->get(route('admin.activity-logs.index'))->assertForbidden();
        $this->actingAs($admin)->get($logs)->assertForbidden();
        $this->get(route('admin.activity-logs.index'))->assertOk()
            ->assertSeeText('Internal activity')->assertDontSeeText('Concern submitted');
    }

    private function user(string $role): User
    {
        $user = User::query()->create([
            'first_name' => $role,
            'email' => Str::uuid().'@example.test',
            'password' => 'test-password',
            'role' => $role,
            'account_status' => 'Active',
        ]);
        if ($role === 'Member') {
            DB::table('members')->insert(['user_id' => $user->user_id, 'first_name' => 'Taylor', 'last_name' => 'Member']);
        }

        return $user;
    }
}
