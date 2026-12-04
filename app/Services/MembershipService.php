<?php

namespace App\Services;

use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\MembershipRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MembershipService
{
    /** @param array<string, mixed> $validated */
    public function approveRequest(
        MembershipRequest $membershipRequest,
        User $actor,
        array $validated,
        MembershipActivationService $activationService,
    ): Membership {
        return DB::transaction(function () use ($membershipRequest, $actor, $validated, $activationService): Membership {
            $lockedRequest = MembershipRequest::query()->whereKey($membershipRequest->request_id)->lockForUpdate()->firstOrFail();
            if ($lockedRequest->request_status !== 'Pending') {
                abort(409, 'This membership request has already been reviewed.');
            }
            $member = Member::query()->findOrFail($lockedRequest->member_id);
            $plan = MembershipPlan::query()->findOrFail($lockedRequest->plan_id);
            $renewalOf = $lockedRequest->request_type === 'Renewal'
                ? Membership::query()->findOrFail($lockedRequest->membership_id)
                : null;
            $createdMembership = $activationService->activate(
                $member, $plan, $actor,
                $validated['payment_method'],
                $validated['reference_number'] ?? null,
                $validated['payment_notes'] ?? null,
                $renewalOf,
                $lockedRequest,
            );
            $lockedRequest->request_status = 'Approved';
            if ($lockedRequest->request_type === 'Purchase') {
                $lockedRequest->membership_id = $createdMembership->membership_id;
            }
            $lockedRequest->reviewed_by = $actor->user_id;
            $lockedRequest->reviewed_at = now();
            $lockedRequest->decision_reason = $validated['decision_reason'] ?? null;
            $lockedRequest->save();
            return $createdMembership;
        });
    }

    public function rejectRequest(MembershipRequest $membershipRequest, User $actor, ?string $reason): void
    {
        DB::transaction(function () use ($membershipRequest, $actor, $reason): void {
            $lockedRequest = MembershipRequest::query()->whereKey($membershipRequest->request_id)->lockForUpdate()->firstOrFail();
            if ($lockedRequest->request_status !== 'Pending') {
                abort(409, 'This membership request has already been reviewed.');
            }
            $lockedRequest->request_status = 'Rejected';
            $lockedRequest->reviewed_by = $actor->user_id;
            $lockedRequest->reviewed_at = now();
            $lockedRequest->decision_reason = $reason;
            $lockedRequest->save();
        });
    }
    public function createPurchaseRequest(Member $member, MembershipPlan $plan, User $actor, ?string $reason): MembershipRequest
    {
        return DB::transaction(function () use ($member, $plan, $actor, $reason): MembershipRequest {
            $lockedMember = Member::query()->whereKey($member->member_id)->lockForUpdate()->firstOrFail();
            if ($lockedMember->member_status !== 'Active') {
                throw ValidationException::withMessages(['member_id' => 'Only active members can submit membership requests.']);
            }
            $lockedPlan = MembershipPlan::query()->whereKey($plan->plan_id)->lockForUpdate()->firstOrFail();
            if ($lockedPlan->plan_status !== 'Active') {
                throw ValidationException::withMessages(['plan_id' => 'Only active membership plans can be requested.']);
            }
            if ($lockedMember->memberships()->where('membership_status', 'Active')->whereDate('end_date', '>=', today()->toDateString())->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['plan_id' => 'You already have an active or upcoming membership. Submit a renewal request instead.']);
            }
            if ($lockedMember->membershipRequests()->where('request_type', 'Purchase')->where('request_status', 'Pending')->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['plan_id' => 'A purchase request is already pending for this member.']);
            }
            return $lockedMember->membershipRequests()->create([
                'membership_id' => null,
                'plan_id' => $lockedPlan->plan_id,
                'requested_by' => $actor->user_id,
                'request_type' => 'Purchase',
                'request_status' => 'Pending',
                'request_reason' => $reason,
                'requested_at' => now(),
            ]);
        });
    }

    public function createRenewalRequest(Member $member, Membership $membership, MembershipPlan $plan, User $actor, ?string $reason): MembershipRequest
    {
        return DB::transaction(function () use ($member, $membership, $plan, $actor, $reason): MembershipRequest {
            $lockedMember = Member::query()->whereKey($member->member_id)->lockForUpdate()->firstOrFail();
            if ($lockedMember->member_status !== 'Active') {
                throw ValidationException::withMessages(['member_id' => 'Only active members can submit membership requests.']);
            }
            $renewal = Membership::query()->whereKey($membership->membership_id)->where('member_id', $lockedMember->member_id)->lockForUpdate()->firstOrFail();
            if (! in_array($renewal->membership_status, ['Active', 'Expired'], true)) {
                throw ValidationException::withMessages(['membership_id' => 'Only active or expired memberships can be renewed.']);
            }
            $lockedPlan = MembershipPlan::query()->whereKey($plan->plan_id)->lockForUpdate()->firstOrFail();
            if ($lockedPlan->plan_status !== 'Active') {
                throw ValidationException::withMessages(['plan_id' => 'Only active membership plans can be requested.']);
            }
            if (! $lockedMember->membershipsByRenewalPriority()->lockForUpdate()->first()?->is($renewal)) {
                throw ValidationException::withMessages(['membership_id' => 'Your membership has changed. Use the renewal form on My Memberships to request an extension.']);
            }
            if ($renewal->requests()->where('request_type', 'Renewal')->whereIn('request_status', ['Pending', 'Approved'])->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['membership_id' => 'A renewal request is already pending or approved for this membership.']);
            }
            return $lockedMember->membershipRequests()->create([
                'membership_id' => $renewal->membership_id,
                'plan_id' => $lockedPlan->plan_id,
                'requested_by' => $actor->user_id,
                'request_type' => 'Renewal',
                'request_status' => 'Pending',
                'request_reason' => $reason,
                'requested_at' => now(),
            ]);
        });
    }

    public function assignPaidMembership(
        Member $member,
        MembershipPlan $plan,
        User $actor,
        string $paymentMethod,
        ?string $referenceNumber,
        ?string $paymentNotes,
        ?Membership $renewalOf,
        MembershipActivationService $activationService,
        ?int $expectedMembershipId = null,
    ): Membership {
        return DB::transaction(fn (): Membership => $activationService->activate(
            $member,
            $plan,
            $actor,
            $paymentMethod,
            $referenceNumber,
            $paymentNotes,
            $renewalOf,
            selectRenewalAutomatically: true,
            expectedMembershipId: $expectedMembershipId,
        ));
    }
}
