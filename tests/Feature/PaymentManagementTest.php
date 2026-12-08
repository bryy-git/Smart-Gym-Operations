<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase as BaseTestCase;

class PaymentManagementTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('payments');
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

        Schema::create('payments', function (Blueprint $table): void {
            $table->bigIncrements('payment_id');
            $table->unsignedBigInteger('membership_id');
            $table->decimal('amount', 10, 2);
            $table->string('payment_method', 20);
            $table->string('reference_number', 150)->nullable();
            $table->dateTime('payment_date');
            $table->unsignedBigInteger('received_by');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('membership_id')->references('membership_id')->on('memberships');
            $table->foreign('received_by')->references('user_id')->on('users');
        });
    }

    public function test_staff_records_payment_and_admin_can_view_details_and_print_receipt(): void
    {
        $staff = $this->makeUser('Staff', 'staff@example.test');
        $membership = $this->makeMembership($this->makeMember());
        $this->travelTo(Carbon::parse('2026-12-02 17:08:00', 'UTC'));
        $paymentDate = '2026-12-03T00:08';

        $this->actingAs($staff)
            ->get(route('staff.payments.create'))
            ->assertOk()
            ->assertSee('Record Payment')
            ->assertSee('max="2026-12-03T01:08"', false);

        $this->post(route('staff.payments.store'), [
            'membership_id' => $membership->membership_id,
            'amount' => '75.25',
            'payment_method' => 'GCash',
            'reference_number' => 'GC-750',
            'payment_date' => $paymentDate,
            'notes' => 'Front desk receipt',
        ])->assertRedirect();

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('75.25', $payment->amount);
        $this->assertSame('GCash', $payment->payment_method);
        $this->assertSame('GC-750', $payment->reference_number);
        $this->assertSame('Front desk receipt', $payment->notes);
        $this->assertSame($staff->user_id, $payment->received_by);
        $this->assertDatabaseHas('payments', ['payment_date' => '2026-12-02 16:08:00']);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $staff->user_id,
            'action' => 'Payment recorded',
            'affected_entity' => 'Payment',
            'affected_record_id' => $payment->payment_id,
            'old_values' => null,
            'new_values' => null,
        ]);

        $this->actingAs($this->makeUser('Admin', 'admin@example.test'))
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('75.25')
            ->assertSee('GC-750')
            ->assertSee('Dec 3, 2026 12:08 AM');
        $this->get(route('admin.activity-logs.index', ['search' => 'GCash']))->assertOk()
            ->assertSeeText('Amount paid: ₱75.25')
            ->assertSeeText('Method: GCash')
            ->assertSeeText('Paid at: Dec 3, 2026 12:08 AM PHT');
        $createPage = $this->get(route('admin.payments.create'))
            ->assertOk()
            ->assertSee('class="portal-breadcrumb" aria-label="Breadcrumb"', false)
            ->assertSee('<a href="'.route('admin.payments.index').'">Payments</a>', false)
            ->assertSee('aria-current="page">Record Payment</span>', false)
            ->assertDontSee('class="breadcrumb"', false)
            ->assertSee('class="sidebar-portal-brand"', false);
        $this->assertSame(1, substr_count($createPage->getContent(), 'class="app-header portal-header"'));
        $this->actingAs($staff)
            ->get(route('staff.payments.show', $payment))
            ->assertOk()
            ->assertSee('Payment Details')
            ->assertSee('<a href="'.route('staff.payments.index').'">Payments</a>', false)
            ->assertSee('aria-current="page">Payment Details</span>', false);
        $this->get(route('staff.payments.receipt', $payment))
            ->assertOk()
            ->assertSee('Payment Receipt')
            ->assertSee('Print Receipt')
            ->assertSee('GC-750')
            ->assertSee('Dec 3, 2026 12:08 AM PHT');
    }

    public function test_payment_validation_rejects_nonpositive_amount_invalid_method_and_future_date(): void
    {
        $staff = $this->makeUser('Staff', 'staff@example.test');
        $membership = $this->makeMembership($this->makeMember());
        $this->travelTo(Carbon::parse('2026-12-02 17:08:00', 'UTC'));

        $this->actingAs($staff)
            ->from(route('staff.payments.create'))
            ->post(route('staff.payments.store'), [
                'membership_id' => $membership->membership_id,
                'amount' => '0.00',
                'payment_method' => 'Crypto',
                'payment_date' => '2026-12-03T01:09',
            ])
            ->assertRedirect(route('staff.payments.create'))
            ->assertSessionHasErrors(['amount', 'payment_method', 'payment_date']);

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_admin_payment_cards_count_distinct_memberships_and_follow_payment_filters(): void
    {
        $member = $this->makeMember();
        $monthly = $this->makeMembership($member);
        $renewal = $this->makeMembership($member, $monthly->plan);
        $annual = $this->makeMembership($member, MembershipPlan::create([
            'plan_name' => 'Annual', 'duration_days' => 365, 'price' => '1500.00', 'plan_status' => 'Active',
        ]));

        $this->makePayment($monthly, 'MONTHLY-1');
        $this->makePayment($monthly, 'MONTHLY-2');
        $this->makePayment($renewal, 'RENEWAL')->update(['payment_method' => 'Card']);
        $this->makePayment($annual, 'ANNUAL', '1500.00')->update(['payment_method' => 'Card']);

        $admin = $this->makeUser('Admin', 'payment-summary-admin@example.test');
        $this->actingAs($admin)->get(route('admin.payments.index'))->assertOk()
            ->assertSeeInOrder(['Memberships by plan', '<dt>Monthly</dt>', '<dd>2</dd>', '<dt>Annual</dt>', '<dd>1</dd>'], false);
        $this->get(route('admin.payments.index', ['method' => 'Cash']))->assertOk()
            ->assertSeeInOrder(['Based on matching payments', '<dt>Monthly</dt>', '<dd>1</dd>'], false)
            ->assertDontSee('<dt>Annual</dt>', false);
        $this->get(route('admin.payments.index', ['method' => 'GCash']))->assertOk()
            ->assertSee('No memberships match these payment filters.');

        $staff = $this->makeUser('Staff', 'payment-summary-staff@example.test');
        $this->actingAs($staff)->get(route('staff.payments.index'))->assertOk()
            ->assertDontSee('Memberships by plan');
    }

    public function test_payments_can_be_filtered_by_an_inclusive_date_range_and_existing_filters(): void
    {
        $membership = $this->makeMembership($this->makeMember());
        foreach ([
            ['DATE-BEFORE', '2026-11-30 15:59:59', 'Cash'],
            ['DATE-START', '2026-11-30 16:00:00', 'Cash'],
            ['DATE-END', '2026-12-01 15:59:59', 'Cash'],
            ['DATE-AFTER', '2026-12-01 16:00:00', 'Cash'],
            ['DATE-GCASH', '2026-12-01 04:00:00', 'GCash'],
            ['UNRELATED', '2026-12-01 04:00:00', 'Cash'],
        ] as [$reference, $date, $method]) {
            $this->makePayment($membership, $reference)->update(['payment_date' => $date, 'payment_method' => $method]);
        }

        $staff = $this->makeUser('Staff', 'date-filter-staff@example.test');
        $this->actingAs($staff)->get(route('staff.payments.index', [
            'search' => 'DATE-', 'method' => 'Cash', 'date_from' => '2026-12-01', 'date_to' => '2026-12-01',
        ]))->assertOk()->assertSee('2 payments found')
            ->assertSee('DATE-START')->assertSee('DATE-END')
            ->assertSee('Dec 1, 2026 12:00 AM')->assertSee('Dec 1, 2026 11:59 PM')
            ->assertDontSee('DATE-BEFORE')->assertDontSee('DATE-AFTER')
            ->assertDontSee('DATE-GCASH')->assertDontSee('UNRELATED');

        $admin = $this->makeUser('Admin', 'date-filter-admin@example.test');
        $this->actingAs($admin)->get(route('admin.payments.index', ['date_from' => '2026-12-02']))
            ->assertOk()->assertSee('<details class="payment-date-range">', false)
            ->assertSee('From Dec 2, 2026')->assertSee('DATE-AFTER')->assertDontSee('DATE-END');
        $this->get(route('admin.payments.index', ['date_to' => '2026-11-30']))
            ->assertOk()->assertSee('DATE-BEFORE')->assertDontSee('DATE-START');
        $this->from(route('admin.payments.index'))->get(route('admin.payments.index', [
            'date_from' => '2026-12-02', 'date_to' => '2026-12-01',
        ]))->assertRedirect(route('admin.payments.index'))->assertSessionHasErrors('date_to');
    }

    public function test_payment_pdf_dialog_prefills_applied_filters_and_exports_the_selected_date_range(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02 17:08:00', 'UTC'));
        $membership = $this->makeMembership($this->makeMember());
        $this->makePayment($membership, 'PDF-INCLUDED')->update(['payment_date' => '2026-11-30 16:00:00']);
        $this->makePayment($membership, 'PDF-OUTSIDE')->update(['payment_date' => '2026-12-01 16:00:00']);
        $this->makePayment($membership, 'PDF-OTHER-METHOD')->update(['payment_date' => '2026-12-01 04:00:00', 'payment_method' => 'GCash']);
        $filters = ['search' => 'PDF-', 'method' => 'Cash', 'date_from' => '2026-12-01', 'date_to' => '2026-12-01'];
        $downloadUrl = route('staff.payments.download-pdf', $filters);
        $pdf = "%PDF-1.4 example\n";
        Process::fake(['*' => Process::result(output: $pdf)]);

        $this->actingAs($this->makeUser('Staff', 'pdf-staff@example.test'));
        $tableFilters = array_replace($filters, ['date_from' => '2026-11-30', 'date_to' => '2026-12-02']);
        $indexUrl = route('staff.payments.index', $tableFilters + ['page' => 2]);
        $this->get($indexUrl)->assertOk()
            ->assertSee('aria-controls="payment-pdf-dialog"', false)
            ->assertSee('action="'.route('staff.payments.download-pdf').'" data-turbo="false"', false)
            ->assertSee('type="hidden" name="search" value="PDF-"', false)
            ->assertSee('type="hidden" name="method" value="Cash"', false)
            ->assertSee('id="payment-pdf-date-from" name="date_from" type="date" value="2026-11-30"', false)
            ->assertSee('id="payment-pdf-date-to" name="date_to" type="date" value="2026-12-02"', false);
        Process::assertNothingRan();
        $this->from($indexUrl)->get(route('staff.payments.download-pdf', array_replace($filters, ['date_to' => '2026-11-30'])))
            ->assertRedirect($indexUrl)->assertSessionHasErrors('date_to');
        Process::assertNothingRan();
        $this->get($downloadUrl)->assertOk()->assertDownload('payments-2026-12-03.pdf')
            ->assertHeader('Content-Type', 'application/pdf')->assertContent($pdf);
        Process::assertRan(function ($process) use ($filters): bool {
            $payload = json_decode($process->input, true, flags: JSON_THROW_ON_ERROR);

            return $process->environment['PYTHONPATH'] === config('payment_reports.packages')
                && $payload['filters'] === $filters
                && $payload['generated_date'] === 'Dec 3, 2026'
                && $payload['generated_time'] === '1:08 AM'
                && array_column($payload['rows'], 'reference') === ['PDF-INCLUDED']
                && $payload['rows'][0]['received_date'] === 'Dec 1, 2026'
                && $payload['rows'][0]['received_time'] === '12:00 AM';
        });

        $this->actingAs($this->makeUser('Admin', 'pdf-admin@example.test'))
            ->get(route('admin.payments.download-pdf', $filters))->assertOk();
        $this->actingAs($membership->member->user)->get($downloadUrl)->assertForbidden();
    }

    public function test_members_can_only_view_their_own_payment_history_and_receipts(): void
    {
        $memberUser = $this->makeUser('Member', 'member@example.test');
        $ownMember = $this->makeMember($memberUser);
        $otherMember = $this->makeMember($this->makeUser('Member', 'other@example.test'));
        $ownPayment = $this->makePayment($this->makeMembership($ownMember), 'OWN-REF');
        $paymentWithoutReference = $this->makePayment($ownPayment->membership, null);
        $otherPayment = $this->makePayment($this->makeMembership($otherMember), 'OTHER-REF');

        $this->actingAs($memberUser)
            ->get(route('member.payments.index'))
            ->assertOk()
            ->assertSee('OWN-REF')
            ->assertDontSee('OTHER-REF');

        $this->get(route('member.payments.show', $ownPayment))
            ->assertOk()
            ->assertSee('OWN-REF');
        $this->get(route('member.payments.receipt', $ownPayment))
            ->assertOk()
            ->assertSee('Payment Receipt')
            ->assertSee('OWN-REF');
        $this->get(route('member.payments.show', $paymentWithoutReference))
            ->assertOk()
            ->assertSee('<dt>Reference Number</dt><dd>N/A</dd>', false);
        $this->get(route('member.payments.receipt', $paymentWithoutReference))
            ->assertOk()
            ->assertSee('<dt>Reference Number</dt><dd>N/A</dd>', false);
        $this->get(route('member.payments.show', $otherPayment))->assertNotFound();
        $this->get(route('member.payments.receipt', $otherPayment))->assertNotFound();
        $this->get(route('admin.payments.index'))->assertForbidden();
    }

    public function test_guests_are_redirected_from_payment_pages(): void
    {
        $this->get(route('admin.payments.index'))->assertRedirect('/login');
        $this->get(route('member.payments.index'))->assertRedirect('/login');
    }

    public function test_payment_routes_have_no_delete_endpoint(): void
    {
        foreach (app('router')->getRoutes() as $route) {
            if (str_contains($route->uri(), 'payment')) {
                $this->assertNotContains('DELETE', $route->methods());
            }
        }
    }

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'first_name' => 'Test',
            'last_name' => $role,
            'email' => $email,
            'password' => Hash::make('test-password-123'),
            'role' => $role,
            'account_status' => 'Active',
        ]);
    }

    private function makeMember(?User $user = null): Member
    {
        $user ??= $this->makeUser('Member', 'member@example.test');

        return Member::create([
            'user_id' => $user->user_id,
            'first_name' => 'Member',
            'last_name' => $user->last_name,
            'phone' => '555-0000',
            'member_status' => 'Active',
        ]);
    }

    private function makeMembership(Member $member, ?MembershipPlan $plan = null): Membership
    {
        $plan ??= MembershipPlan::create([
            'plan_name' => 'Monthly',
            'duration_days' => 30,
            'price' => '100.00',
            'plan_status' => 'Active',
        ]);

        return Membership::create([
            'member_id' => $member->member_id,
            'plan_id' => $plan->plan_id,
            'plan_name_snapshot' => $plan->plan_name,
            'plan_price_snapshot' => $plan->price,
            'plan_duration_snapshot' => $plan->duration_days,
            'start_date' => today()->toDateString(),
            'end_date' => today()->copy()->addDays(29)->toDateString(),
            'membership_status' => 'Active',
        ]);
    }

    private function makePayment(
        Membership $membership,
        ?string $reference = 'PAY-1',
        string $amount = '100.00',
    ): Payment {
        $receiver = $this->makeUser('Staff', 'receiver-'.uniqid().'@example.test');

        return Payment::create([
            'membership_id' => $membership->membership_id,
            'amount' => $amount,
            'payment_method' => 'Cash',
            'reference_number' => $reference,
            'payment_date' => now(),
            'received_by' => $receiver->user_id,
            'notes' => null,
        ]);
    }
}
