<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase as BaseTestCase;

class MemberManagementTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('members');
        Schema::dropIfExists('memberships');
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
            $table->unsignedBigInteger('application_id')->nullable()->unique();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('phone', 30);
            $table->date('date_of_birth')->nullable();
            $table->string('member_status', 20);
            $table->string('rfid_uid', 20)->nullable()->unique();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->foreign('user_id')->references('user_id')->on('users');
            $table->foreign('created_by')->references('user_id')->on('users');
        });

        Schema::create('memberships', function (Blueprint $table): void {
            $table->bigIncrements('membership_id');
            $table->unsignedBigInteger('member_id');
            $table->unsignedBigInteger('plan_id')->nullable();
            $table->string('plan_name_snapshot');
            $table->decimal('plan_price_snapshot', 10, 2);
            $table->unsignedInteger('plan_duration_snapshot');
            $table->string('membership_status', 20);
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamps();
            $table->foreign('member_id')->references('member_id')->on('members');
        });
    }

    public function test_admin_and_staff_routes_are_role_and_account_status_protected(): void
    {
        $admin = $this->makeUser('Admin', 'admin@example.test');
        $staff = $this->makeUser('Staff', 'staff@example.test');
        $member = $this->makeUser('Member', 'member@example.test');

        $this->actingAs($admin)->get('/admin/members')
            ->assertOk()
            ->assertSee('class="portal-breadcrumb" aria-label="Breadcrumb"', false)
            ->assertSee('aria-current="page">Members</span>', false)
            ->assertSee('class="sidebar-portal-brand"', false)
            ->assertDontSee('<a class="brand"', false);
        $this->actingAs($admin)->get('/staff/members')->assertForbidden();
        $this->actingAs($staff)->get('/staff/members')->assertOk()
            ->assertSee('aria-current="page">Members</span>', false)
            ->assertDontSee('class="record-directory-location"', false);
        $this->actingAs($staff)->get('/admin/members')->assertForbidden();
        $this->actingAs($member)->get('/admin/members')->assertForbidden();
        $this->actingAs($member)->get('/staff/members')->assertForbidden();

        $disabledAdmin = $this->makeUser('Admin', 'disabled-admin@example.test', 'Disabled');
        $this->actingAs($disabledAdmin)->get('/admin/members')->assertForbidden();
    }

    public function test_staff_can_assign_and_remove_an_rfid_card_and_cannot_assign_it_twice(): void
    {
        $staff = $this->makeUser('Staff', 'staff@example.test');
        $first = $this->makeMember($staff, 'First', 'Member', 'first@example.test');
        $second = $this->makeMember($staff, 'Second', 'Member', 'second@example.test');

        $this->actingAs($staff)->patch(route('staff.members.rfid-card.update', $first), [
            'rfid_uid' => 'aa:46:72:83',
        ])->assertRedirect(route('staff.members.show', $first));
        $this->assertSame('AA467283', $first->fresh()->rfid_uid);

        $this->patch(route('staff.members.rfid-card.update', $second), [
            'rfid_uid' => 'AA467283',
        ])->assertSessionHasErrors('rfid_uid');
        $this->assertNull($second->fresh()->rfid_uid);

        $this->patch(route('staff.members.rfid-card.update', $first), [
            'rfid_uid' => '',
        ])->assertRedirect(route('staff.members.show', $first));
        $this->assertNull($first->fresh()->rfid_uid);
    }

    public function test_guests_are_redirected_and_only_admins_can_access_member_deletion(): void
    {
        $this->get('/admin/members')->assertRedirect('/login');
        $this->get('/staff/members')->assertRedirect('/login');

        $staff = $this->makeUser('Staff', 'staff@example.test');
        $member = $this->makeMember($staff, 'First', 'Member', 'first@example.test');
        $confirmation = route('admin.members.delete.confirm', $member);
        $delete = route('admin.members.destroy', $member);

        $this->get($confirmation)->assertRedirect('/login');
        $this->delete($delete)->assertRedirect('/login');
        $this->actingAs($staff)->get($confirmation)->assertForbidden();
        $this->delete($delete, ['confirm_member_deletion' => '1'])->assertForbidden();
        $this->get(route('staff.members.show', $member))->assertOk()->assertDontSee('Delete member');
    }

    public function test_admin_must_confirm_before_permanently_deleting_a_member_and_related_records(): void
    {
        $admin = $this->makeUser('Admin', 'admin@example.test');
        $member = $this->makeMember($admin, 'First', 'Member', 'first@example.test');
        $other = $this->makeMember($admin, 'Other', 'Member', 'other@example.test');
        $confirmation = route('admin.members.delete.confirm', $member);
        $delete = route('admin.members.destroy', $member);

        $this->actingAs($admin)->get(route('admin.members.index'))->assertSee($confirmation);
        $this->get(route('admin.members.show', $member))->assertSee($confirmation);

        $this->createMemberDeletionTables();
        $relatedRows = $this->createMemberDeletionRecords($member);
        $otherRows = $this->createMemberDeletionRecords($other);

        $this->get($confirmation)->assertOk()
            ->assertSee('Permanently delete member?')
            ->assertSee($member->user->email)
            ->assertSee('Cancel');
        $this->from($confirmation)->delete($delete)
            ->assertRedirect($confirmation)
            ->assertSessionHasErrors('confirm_member_deletion');
        $this->assertModelExists($member);
        $this->assertModelExists($member->user);

        $this->delete($delete, ['confirm_member_deletion' => '1'])
            ->assertRedirect(route('admin.members.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($member);
        $this->assertModelMissing($member->user);
        $this->assertModelExists($other);
        $this->assertModelExists($other->user);
        foreach ($relatedRows as $table => $row) {
            $this->assertDatabaseMissing($table, $row);
            $this->assertDatabaseHas($table, $otherRows[$table]);
        }
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->getKey(),
            'action' => 'Member permanently deleted',
            'affected_record_id' => $member->getKey(),
        ]);
        $this->get($confirmation)->assertNotFound();
    }

    public function test_member_with_active_membership_can_be_deactivated_but_cannot_be_deleted(): void
    {
        $admin = $this->makeUser('Admin', 'admin@example.test');
        $member = $this->makeMember($admin, 'First', 'Member', 'first@example.test');
        $this->createMemberDeletionTables();
        $relatedRows = $this->createMemberDeletionRecords($member);
        DB::table('memberships')->where($relatedRows['memberships'])->update(['end_date' => today()->toDateString()]);

        $show = route('admin.members.show', $member);
        $confirmation = route('admin.members.delete.confirm', $member);
        $delete = route('admin.members.destroy', $member);
        $deactivate = route('admin.members.status.confirm', [$member, 'Inactive']);

        $this->actingAs($admin)->get(route('admin.members.index'))->assertOk()->assertDontSee($confirmation)->assertSee($deactivate);
        $this->get($show)->assertOk()->assertDontSee($confirmation)->assertSee($deactivate)
            ->assertSeeText('This member cannot be deleted while their membership is active.');
        $this->get($confirmation)->assertRedirect($show)->assertSessionHas('error');
        $this->delete($delete, ['confirm_member_deletion' => '1'])->assertStatus(303)->assertRedirect($show)->assertSessionHas('error');

        $this->patch(route('admin.members.status.update', [$member, 'Inactive']), ['confirm_status_change' => '1'])->assertRedirect($show);
        $this->assertSame('Inactive', $member->fresh()->member_status);
        $this->assertSame('Disabled', $member->user->fresh()->account_status);
        $this->delete($delete, ['confirm_member_deletion' => '1'])->assertRedirect($show)->assertSessionHas('error');

        $this->assertDatabaseHas('memberships', $relatedRows['memberships'] + ['membership_status' => 'Active']);
        foreach ($relatedRows as $table => $row) {
            $this->assertDatabaseHas($table, $row);
        }
        $this->assertDatabaseMissing('activity_logs', [
            'action' => 'Member permanently deleted',
            'affected_record_id' => $member->getKey(),
        ]);
    }

    public function test_member_list_searches_case_insensitively_filters_and_preserves_pagination_query(): void
    {
        $admin = $this->makeUser('Admin', 'admin@example.test');
        $this->actingAs($admin);

        $this->makeMember($admin, 'mIxEd', 'Needle', 'mixedneedle@example.test');
        $this->makeMember($admin, 'Other', 'Person', 'other@example.test', 'Inactive', 'Disabled');

        $this->get('/admin/members?search=IXEDNEE&status=Active')
            ->assertOk()
            ->assertSee('Members')
            ->assertSee('Manage member profiles and their accounts.')
            ->assertSee('mIxEd Needle')
            ->assertSee('mixedneedle@example.test')
            ->assertDontSee('Other Person');

        $this->get('/admin/members?search=needle%40example.test')
            ->assertOk()
            ->assertSee('mIxEd Needle')
            ->assertDontSee('Other Person');

        for ($index = 0; $index < 10; $index++) {
            $this->makeMember(
                $admin,
                'Needle',
                sprintf('Person %02d', $index),
                sprintf('needle%02d@example.test', $index),
            );
        }

        $this->get('/admin/members?search=needle&status=Active')
            ->assertOk()
            ->assertSee('search=needle&amp;status=Active&amp;page=2', false);

        $this->get('/admin/members?search=needle&status=Active&page=2')
            ->assertOk()
            ->assertSee('Person 09')
            ->assertDontSee('Person 08');
    }

    public function test_empty_and_filtered_member_states_are_displayed(): void
    {
        $admin = $this->makeUser('Admin', 'admin@example.test');

        $this->actingAs($admin)
            ->get('/admin/members')
            ->assertOk()
            ->assertSee('No members have been added yet.');

        $this->makeMember($admin, 'Only', 'Active', 'active@example.test');
        $this->makeMember($admin, 'Mismatch', 'Status', 'mismatch@example.test', 'Active', 'Disabled');

        $this->get('/admin/members')
            ->assertOk()
            ->assertSee('Member and user account statuses do not match.');

        $this->get('/admin/members?search=not-found&status=Inactive')
            ->assertOk()
            ->assertSee('No search results.')
            ->assertSee('Clear filters');
    }

    public function test_member_creation_validates_hashes_password_and_creates_both_records(): void
    {
        $admin = $this->makeUser('Admin', 'admin@example.test');
        $this->actingAs($admin);
        $this->get('/admin/members/create')
            ->assertOk()
            ->assertSee('Initial Password')
            ->assertSee('Add card')
            ->assertSee('data-enrollment-url="'.route('admin.rfid-enrollments.store').'"', false)
            ->assertDontSee('name="role"');

        $payload = [
            'first_name' => 'Taylor',
            'last_name' => 'Member',
            'email' => 'taylor@example.test',
            'password' => 'a-very-long-password',
            'password_confirmation' => 'a-very-long-password',
            'phone' => '+1 555 0100',
            'date_of_birth' => '2000-02-29',
        ];

        $this->post('/admin/members', $payload)->assertSessionHasErrors('rfid_uid');
        $this->assertDatabaseCount('members', 0);

        $payload['rfid_uid'] = 'aa:46:72:83';
        $response = $this->post('/admin/members', $payload);
        $user = User::where('email', 'taylor@example.test')->firstOrFail();
        $member = Member::where('user_id', $user->user_id)->firstOrFail();

        $response->assertRedirect(route('admin.members.show', $member));
        $this->assertSame('Member', $user->role);
        $this->assertSame('Active', $user->account_status);
        $this->assertSame('Active', $member->member_status);
        $this->assertSame('AA467283', $member->rfid_uid);
        $this->assertSame('+1 555 0100', $member->phone);
        $this->assertSame('2000-02-29', $member->date_of_birth->toDateString());
        $this->assertTrue(Hash::check($payload['password'], $user->password));
        $this->assertNotSame($payload['password'], $user->password);
        $response->assertSessionMissing('_old_input.password');
        $response->assertSessionMissing('_old_input.password_confirmation');
        $this->get(route('admin.members.show', $member))
            ->assertOk()
            ->assertSee('Taylor Member')
            ->assertSee('+1 555 0100')
            ->assertDontSee($user->password);
    }

    public function test_create_validation_preserves_phone_but_not_passwords(): void
    {
        $admin = $this->makeUser('Admin', 'admin@example.test');
        $this->actingAs($admin)
            ->from('/admin/members/create')
            ->post('/admin/members', [
                'first_name' => 'Taylor',
                'last_name' => 'Member',
                'email' => 'invalid',
                'password' => 'short',
                'password_confirmation' => 'different',
                'phone' => '555-0101',
                'date_of_birth' => now()->addDay()->toDateString(),
            ])
            ->assertRedirect('/admin/members/create')
            ->assertSessionHas('_old_input.phone', '555-0101')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation')
            ->assertSessionHasErrors(['email', 'password', 'date_of_birth']);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('members', 0);
    }

    public function test_phone_number_is_required_when_creating_a_member(): void
    {
        $admin = $this->makeUser('Admin', 'admin@example.test');

        $this->actingAs($admin)
            ->from('/admin/members/create')
            ->post('/admin/members', [
                'first_name' => 'Taylor',
                'last_name' => 'Member',
                'email' => 'taylor@example.test',
                'password' => 'a-very-long-password',
                'password_confirmation' => 'a-very-long-password',
                'date_of_birth' => null,
            ])
            ->assertRedirect('/admin/members/create')
            ->assertSessionHasErrors('phone');

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('members', 0);
    }

    public function test_member_creation_rolls_back_the_user_if_member_creation_fails(): void
    {
        $admin = $this->makeUser('Admin', 'admin@example.test');
        $this->actingAs($admin)->withoutExceptionHandling();

        Member::creating(function (): void {
            throw new RuntimeException('Simulated member creation failure.');
        });

        try {
            $this->post('/admin/members', [
                'first_name' => 'Taylor',
                'last_name' => 'Member',
                'email' => 'taylor@example.test',
                'password' => 'a-very-long-password',
                'password_confirmation' => 'a-very-long-password',
                'phone' => '555-0101',
                'rfid_uid' => 'AA467283',
                'date_of_birth' => null,
            ]);
            $this->fail('The simulated member creation failure should have been thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated member creation failure.', $exception->getMessage());
        }

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('members', 0);
    }

    public function test_member_edit_updates_both_profiles_and_rejects_another_users_email(): void
    {
        $admin = $this->makeUser('Admin', 'admin@example.test');
        $member = $this->makeMember($admin, 'Casey', 'Member', 'casey@example.test');
        $otherUser = $this->makeUser('Member', 'taken@example.test');
        $this->actingAs($admin);
        $this->get('/admin/members/'.$member->member_id.'/edit')
            ->assertOk()
            ->assertSee('data-enrollment-url="'.route('admin.rfid-enrollments.store').'"', false)
            ->assertDontSee('name="password"');

        $this->put('/admin/members/'.$member->member_id, [
            'first_name' => 'Updated',
            'last_name' => 'Member',
            'email' => 'casey@example.test',
            'phone' => '555-0200',
            'date_of_birth' => null,
        ])->assertRedirect(route('admin.members.show', $member));

        $member->refresh();
        $member->user->refresh();
        $this->assertSame('Updated', $member->first_name);
        $this->assertSame('Updated', $member->user->first_name);
        $this->assertSame('555-0200', $member->phone);

        $this->from('/admin/members/'.$member->member_id.'/edit')
            ->put('/admin/members/'.$member->member_id, [
                'first_name' => 'Updated',
                'last_name' => 'Member',
                'email' => $otherUser->email,
                'phone' => '555-0200',
                'date_of_birth' => null,
            ])
            ->assertRedirect('/admin/members/'.$member->member_id.'/edit')
            ->assertSessionHasErrors('email');
    }

    public function test_member_profile_update_rolls_back_the_user_if_member_update_fails(): void
    {
        $admin = $this->makeUser('Admin', 'admin@example.test');
        $member = $this->makeMember($admin, 'Casey', 'Member', 'casey@example.test');
        $this->actingAs($admin)->withoutExceptionHandling();

        Member::saving(function (Member $savingMember): void {
            if ($savingMember->first_name === 'Rollback') {
                throw new RuntimeException('Simulated member update failure.');
            }
        });

        try {
            $this->put('/admin/members/'.$member->member_id, [
                'first_name' => 'Rollback',
                'last_name' => 'Member',
                'email' => 'updated@example.test',
                'phone' => '555-0200',
                'date_of_birth' => null,
            ]);
            $this->fail('The simulated member update failure should have been thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated member update failure.', $exception->getMessage());
        }

        $this->assertSame('Casey', $member->fresh()->first_name);
        $this->assertSame('Test', $member->user->fresh()->first_name);
        $this->assertSame('casey@example.test', $member->user->fresh()->email);
        $this->assertSame('555-0000', $member->fresh()->phone);
    }

    public function test_staff_can_manage_members_using_staff_routes(): void
    {
        $staff = $this->makeUser('Staff', 'staff@example.test');
        $this->actingAs($staff);

        $this->get(route('staff.members.create'))->assertOk()
            ->assertSee('data-enrollment-url="'.route('staff.rfid-enrollments.store').'"', false);

        $this->post('/staff/members', [
            'first_name' => 'Taylor',
            'last_name' => 'Member',
            'email' => 'taylor@example.test',
            'password' => 'a-very-long-password',
            'password_confirmation' => 'a-very-long-password',
            'phone' => '555-0101',
            'rfid_uid' => 'AA467283',
            'date_of_birth' => null,
        ]);

        $member = Member::query()->where('first_name', 'Taylor')->firstOrFail();

        $this->get(route('staff.members.show', $member))
            ->assertOk()
            ->assertSee('Taylor Member');
        $this->get(route('staff.members.edit', $member))->assertOk()
            ->assertSee('data-enrollment-url="'.route('staff.rfid-enrollments.store').'"', false);

        $this->put(route('staff.members.update', $member), [
            'first_name' => 'Updated',
            'last_name' => 'Member',
            'email' => 'taylor@example.test',
            'phone' => '555-0200',
            'date_of_birth' => null,
        ])->assertRedirect(route('staff.members.show', $member));

        $this->patch(route('staff.members.status.update', [$member, 'Inactive']), [
            'confirm_status_change' => '1',
        ])->assertRedirect(route('staff.members.show', $member));

        $this->assertSame('Inactive', $member->fresh()->member_status);
        $this->assertSame('Disabled', $member->user->fresh()->account_status);

        $this->patch(route('staff.members.status.update', [$member, 'Active']), [
            'confirm_status_change' => '1',
        ])->assertRedirect(route('staff.members.show', $member));

        $this->assertSame('Active', $member->fresh()->member_status);
        $this->assertSame('Active', $member->user->fresh()->account_status);
    }

    public function test_status_changes_require_confirmation_and_synchronize_both_records(): void
    {
        $admin = $this->makeUser('Admin', 'admin@example.test');
        $member = $this->makeMember($admin, 'Jordan', 'Member', 'jordan@example.test', 'Active', 'Disabled');
        $this->actingAs($admin);

        $this->get('/admin/members/'.$member->member_id.'/status/Inactive')
            ->assertOk()
            ->assertSee('Current Member Status')
            ->assertSee('Active')
            ->assertSee('Current User Account Status')
            ->assertSee('Disabled')
            ->assertSee('Target Member Status')
            ->assertSee('Target User Account Status');

        $this->patch('/admin/members/'.$member->member_id.'/status/Inactive')
            ->assertSessionHasErrors('confirm_status_change');
        $this->assertSame('Active', $member->fresh()->member_status);
        $this->assertSame('Disabled', $member->user->fresh()->account_status);

        $this->patch('/admin/members/'.$member->member_id.'/status/Inactive', [
            'confirm_status_change' => '1',
        ])->assertRedirect(route('admin.members.show', $member));
        $this->assertSame('Inactive', $member->fresh()->member_status);
        $this->assertSame('Disabled', $member->user->fresh()->account_status);

        $this->patch('/admin/members/'.$member->member_id.'/status/Active', [
            'confirm_status_change' => '1',
        ])->assertRedirect(route('admin.members.show', $member));
        $this->assertSame('Active', $member->fresh()->member_status);
        $this->assertSame('Active', $member->user->fresh()->account_status);
    }

    public function test_status_transaction_rolls_back_if_linked_user_update_fails(): void
    {
        $admin = $this->makeUser('Admin', 'admin@example.test');
        $member = $this->makeMember($admin, 'Riley', 'Member', 'riley@example.test');
        $this->actingAs($admin)->withoutExceptionHandling();

        User::saving(function (User $user): void {
            if ($user->account_status === 'Disabled') {
                throw new RuntimeException('Simulated account update failure.');
            }
        });

        try {
            $this->patch('/admin/members/'.$member->member_id.'/status/Inactive', [
                'confirm_status_change' => '1',
            ]);
            $this->fail('The simulated update failure should have been thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated account update failure.', $exception->getMessage());
        }

        $this->assertSame('Active', $member->fresh()->member_status);
        $this->assertSame('Active', $member->user->fresh()->account_status);
    }

    private function createMemberDeletionTables(): void
    {
        foreach ([
            ['attendance', 'attendance_id', 'members', 'member_id', false],
            ['attendance_corrections', 'correction_id', 'attendance', 'attendance_id', false],
            ['payments', 'payment_id', 'memberships', 'membership_id', false],
            ['membership_requests', 'request_id', 'members', 'member_id', false],
            ['concerns', 'id', 'members', 'member_id', false],
            ['concern_replies', 'id', 'concerns', 'concern_id', true],
            ['notifications', 'notification_id', 'users', 'user_id', false],
            ['notification_deliveries', 'delivery_id', 'notifications', 'notification_id', true],
        ] as [$tableName, $primaryKey, $parentTable, $foreignKey, $cascade]) {
            Schema::create($tableName, function (Blueprint $table) use ($primaryKey, $parentTable, $foreignKey, $cascade): void {
                $table->bigIncrements($primaryKey);
                $table->foreignId($foreignKey)
                    ->constrained($parentTable, $parentTable === 'concerns' ? 'id' : $foreignKey)
                    ->onDelete($cascade ? 'cascade' : 'restrict');
                if ($table->getTable() === 'membership_requests') {
                    $table->foreignId('membership_id')->constrained('memberships', 'membership_id')->restrictOnDelete();
                }
            });
        }
    }

    private function createMemberDeletionRecords(Member $member): array
    {
        $membership = DB::table('memberships')->insertGetId([
            'member_id' => $member->getKey(),
            'plan_name_snapshot' => 'Monthly Plan',
            'plan_price_snapshot' => 500,
            'plan_duration_snapshot' => 30,
            'membership_status' => 'Active',
            'start_date' => today()->subDays(29)->toDateString(),
            'end_date' => today()->subDay()->toDateString(),
        ]);
        $attendance = DB::table('attendance')->insertGetId(['member_id' => $member->getKey()]);
        $notification = DB::table('notifications')->insertGetId(['user_id' => $member->user_id]);
        $concern = DB::table('concerns')->insertGetId(['member_id' => $member->getKey()]);

        $rows = [
            'payments' => ['membership_id' => $membership],
            'membership_requests' => ['member_id' => $member->getKey(), 'membership_id' => $membership],
            'attendance_corrections' => ['attendance_id' => $attendance],
            'notification_deliveries' => ['notification_id' => $notification],
            'concern_replies' => ['concern_id' => $concern],
        ];
        foreach ($rows as $table => $row) {
            DB::table($table)->insert($row);
        }

        return $rows + [
            'memberships' => ['membership_id' => $membership],
            'attendance' => ['attendance_id' => $attendance],
            'notifications' => ['notification_id' => $notification],
            'concerns' => ['id' => $concern],
        ];
    }

    private function makeUser(string $role, string $email, string $status = 'Active'): User
    {
        return User::create([
            'first_name' => 'Test',
            'last_name' => $role,
            'email' => $email,
            'password' => Hash::make('test-password-123'),
            'role' => $role,
            'account_status' => $status,
        ]);
    }

    private function makeMember(
        User $creator,
        string $firstName,
        string $lastName,
        string $email,
        string $memberStatus = 'Active',
        string $accountStatus = 'Active',
    ): Member {
        $user = $this->makeUser('Member', $email, $accountStatus);

        return Member::create([
            'user_id' => $user->user_id,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone' => '555-0000',
            'member_status' => $memberStatus,
            'created_by' => $creator->user_id,
        ]);
    }
}
