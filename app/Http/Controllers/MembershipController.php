<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\MembershipRequest;
use App\Services\DashboardMetricsService;
use App\Services\MembershipActivationService;
use App\Services\MembershipService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MembershipController extends Controller
{
    public function index(Request $request, DashboardMetricsService $metrics): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:190'],
            'status' => ['nullable', Rule::in(['Active', 'Expired', 'Upcoming', 'Suspended', 'Expiring'])],
        ]);
        $routePrefix = $this->routePrefix($request);
        $date = today();
        $today = $date->toDateString();
        $status = $validated['status'] ?? '';
        $active = $metrics->activeMemberships($date);
        $upcoming = Membership::query()->where('membership_status', 'Active')->whereDate('start_date', '>', $today);
        $expiring = $metrics->expiringMemberships($date, $date->copy()->addDays(7));
        $query = match ($status) {
            'Active' => clone $active,
            'Upcoming' => clone $upcoming,
            'Expiring' => clone $expiring,
            default => Membership::query(),
        };

        $matchingTerms = $query
            ->when(
                ! empty($validated['search']),
                function (Builder $query) use ($validated): void {
                    $pattern = '%'.mb_strtolower($validated['search']).'%';
                    $query->where(function (Builder $memberships) use ($pattern): void {
                        $memberships
                            ->whereRaw('LOWER(plan_name_snapshot) LIKE ?', [$pattern])
                            ->orWhereHas('member', function (Builder $members) use ($pattern): void {
                                $members
                                    ->whereRaw('LOWER(first_name) LIKE ?', [$pattern])
                                    ->orWhereRaw('LOWER(last_name) LIKE ?', [$pattern])
                                    ->orWhereHas('user', function (Builder $users) use ($pattern): void {
                                        $users->whereRaw('LOWER(email) LIKE ?', [$pattern]);
                                    });
                            });
                    });
                },
            )
            ->when($status === 'Expired', function (Builder $query) use ($today): void {
                $query->where(function (Builder $statuses) use ($today): void {
                    $statuses
                        ->where('membership_status', 'Expired')
                        ->orWhere(function (Builder $active) use ($today): void {
                            $active->where('membership_status', 'Active')
                                ->whereDate('end_date', '<', $today);
                        });
                });
            })
            ->when($status === 'Suspended', function (Builder $query): void {
                $query->where('membership_status', 'Suspended');
            });

        $memberships = (clone $matchingTerms)->toBase()
            ->select('member_id')
            ->groupBy('member_id')
            ->when($status === 'Expiring', fn ($groups) => $groups->orderByRaw('MIN(end_date) ASC'))
            ->orderByRaw('MAX(start_date) DESC')
            ->orderByDesc('member_id')
            ->paginate(10)
            ->appends($request->query());

        $memberIds = $memberships->getCollection()->pluck('member_id');
        $termsByMember = $matchingTerms
            ->whereIn('member_id', $memberIds)
            ->with('member.user')
            ->when($status === 'Expiring', fn (Builder $terms) => $terms->orderBy('end_date'))
            ->orderByDesc('start_date')
            ->orderByDesc('membership_id')
            ->get()
            ->groupBy('member_id');

        $coverageByMember = $metrics->coverageTerms($memberIds, $date)->get()->groupBy('member_id');
        $memberships->through(function ($group) use ($termsByMember, $coverageByMember, $metrics): ?array {
            $terms = $termsByMember->get($group->member_id, collect());
            $term = $terms->first(fn (Membership $record): bool => $record->display_status === 'Active')
                ?? $terms->last(fn (Membership $record): bool => $record->display_status === 'Upcoming')
                ?? $terms->first();

            return $term === null ? null : [
                'term' => $term,
                'end' => $metrics->coverageEnd($term, $coverageByMember->get($group->member_id, collect())),
            ];
        });

        return view('memberships.index', [
            'routePrefix' => $routePrefix,
            'memberships' => $memberships,
            'activeMembershipCount' => $active->count(),
            'upcomingMembershipCount' => $upcoming->count(),
            'expiringMembershipCount' => $expiring->distinct()->count('member_id'),
            'search' => $validated['search'] ?? '',
            'status' => $status,
        ]);
    }

    public function show(Request $request, Membership $membership): View
    {
        $membership->load([
            'member.user',
            'plan',
            'creator',
            'payments.receiver',
            'requests.requester',
            'requests.reviewer',
        ]);

        return view('memberships.show', [
            'routePrefix' => $this->routePrefix($request),
            'membership' => $membership,
        ]);
    }

    public function assignForm(Request $request): View
    {
        $selectedMember = null;
        if ($request->filled('member_id')) {
            $selectedMember = Member::query()
                ->with('user')
                ->withMax('memberships', 'membership_id')
                ->whereKey($request->integer('member_id'))
                ->where('member_status', 'Active')
                ->whereHas('user', fn (Builder $user) => $user->where('account_status', 'Active'))
                ->first();
        }

        $selectedMembership = $selectedMember?->membershipsByRenewalPriority()->first();

        return view('memberships.assign', [
            'routePrefix' => $this->routePrefix($request),
            'selectedMember' => $selectedMember,
            'selectedMembership' => $selectedMembership,
            'members' => Member::query()
                ->with('user')
                ->withMax('memberships', 'membership_id')
                ->where('member_status', 'Active')
                ->whereHas('user', fn (Builder $user) => $user->where('account_status', 'Active'))
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get(),
            'plans' => MembershipPlan::query()
                ->where('plan_status', 'Active')
                ->orderBy('plan_name')
                ->get(),
        ]);
    }

    public function assign(
        Request $request,
        MembershipActivationService $activationService,
        MembershipService $membershipService,
    ): RedirectResponse {
        $validated = $request->validate([
            'member_id' => ['required', 'integer', Rule::exists('members', 'member_id')],
            'plan_id' => ['required', 'integer', Rule::exists('membership_plans', 'plan_id')],
            'membership_id' => ['nullable', 'integer', Rule::exists('memberships', 'membership_id')],
            'expected_membership_id' => ['nullable', 'integer', 'min:0'],
            'payment_confirmed' => ['required', 'accepted'],
            'payment_method' => ['required', Rule::in(['Cash', 'GCash', 'Card', 'Other'])],
            'reference_number' => ['nullable', 'string', 'max:150'],
            'payment_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $member = Member::query()->findOrFail($validated['member_id']);
        $plan = MembershipPlan::query()->findOrFail($validated['plan_id']);
        $renewalOf = empty($validated['membership_id'])
            ? null
            : Membership::query()->findOrFail($validated['membership_id']);

        $membership = DB::transaction(function () use ($request, $membershipService, $activationService, $member, $plan, $renewalOf, $validated): Membership {
            $membership = $membershipService->assignPaidMembership(
                $member,
                $plan,
                $request->user(),
                $validated['payment_method'],
                $validated['reference_number'] ?? null,
                $validated['payment_notes'] ?? null,
                $renewalOf,
                $activationService,
                isset($validated['expected_membership_id']) ? (int) $validated['expected_membership_id'] : null,
            );
            ActivityLog::record($request, 'Paid membership assigned', 'Membership', ActivityLog::details(
                $this->membershipDetails($membership, $validated['payment_method']),
            ), $membership);

            return $membership;
        });

        return redirect()
            ->route($this->routePrefix($request).'memberships.show', $membership)
            ->with('success', 'Paid membership assigned successfully.');
    }

    public function memberIndex(Request $request): View
    {
        $member = $this->memberForUser($request);
        $requestedMembershipId = $request->integer('membership');
        $focusedMembershipId = $requestedMembershipId > 0 && $member->memberships()->whereKey($requestedMembershipId)->exists()
            ? $requestedMembershipId
            : null;
        $memberships = $member->memberships()
            ->when($focusedMembershipId, fn ($query, $id) => $query->whereKey($id))
            ->with('plan')
            ->withSum('payments as paid_total', 'amount')
            ->orderByDesc('start_date')
            ->orderByDesc('membership_id')
            ->paginate(10, ['*'], 'memberships_page');
        $requests = $member->membershipRequests()
            ->with(['plan', 'membership'])
            ->orderByDesc('requested_at')
            ->paginate(10, ['*'], 'requests_page');

        $latestMembership = $member->membershipsByRenewalPriority()->first();
        $canRequestRenewal = $latestMembership !== null
            && in_array($latestMembership->membership_status, ['Active', 'Expired'], true)
            && ! $latestMembership->requests()
                ->where('request_type', 'Renewal')
                ->whereIn('request_status', ['Pending', 'Approved'])
                ->exists();

        return view('memberships.member-index', [
            'member' => $member,
            'memberships' => $memberships,
            'focusedMembershipId' => $focusedMembershipId,
            'requests' => $requests,
            'latestMembership' => $latestMembership,
            'canRequestRenewal' => $canRequestRenewal,
            'plans' => MembershipPlan::query()->where('plan_status', 'Active')->orderBy('plan_name')->get(),
        ]);
    }

    public function storePurchaseRequest(
        Request $request,
        MembershipPlan $plan,
        MembershipService $membershipService,
    ): RedirectResponse {
        $validated = $request->validate([
            'request_reason' => ['nullable', 'string', 'max:2000'],
        ]);
        $member = $this->memberForUser($request);

        DB::transaction(function () use ($request, $membershipService, $member, $plan, $validated): void {
            $purchase = $membershipService->createPurchaseRequest($member, $plan, $request->user(), $validated['request_reason'] ?? null);
            ActivityLog::record($request, 'Membership purchase requested', 'Membership request', ActivityLog::details([
                'Requested plan' => $purchase->plan->plan_name,
                'Status' => $purchase->request_status,
            ]), $purchase);
        });

        return redirect()
            ->route('member.memberships.index')
            ->with('status', 'Your purchase request has been submitted for review.');
    }

    public function storeRenewalRequest(
        Request $request,
        Membership $membership,
        MembershipService $membershipService,
    ): RedirectResponse {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', Rule::exists('membership_plans', 'plan_id')],
            'request_reason' => ['nullable', 'string', 'max:2000'],
        ]);
        $member = $this->memberForUser($request);

        $plan = MembershipPlan::query()->findOrFail($validated['plan_id']);
        DB::transaction(function () use ($request, $membershipService, $member, $membership, $plan, $validated): void {
            $renewal = $membershipService->createRenewalRequest($member, $membership, $plan, $request->user(), $validated['request_reason'] ?? null);
            ActivityLog::record($request, 'Membership renewal requested', 'Membership request', ActivityLog::details([
                'Requested plan' => $renewal->plan->plan_name,
                'Status' => $renewal->request_status,
            ]), $renewal);
        });

        return redirect()
            ->route('member.memberships.index')
            ->with('status', 'Your renewal request has been submitted for review.');
    }

    public function requests(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['Pending', 'Approved', 'Rejected'])],
            'type' => ['nullable', Rule::in(['Purchase', 'Renewal'])],
        ]);
        $routePrefix = $this->routePrefix($request);

        $requests = MembershipRequest::query()
            ->with(['member.user', 'plan', 'membership'])
            ->when(
                ! empty($validated['status']),
                fn (Builder $query): Builder => $query->where('request_status', $validated['status']),
            )
            ->when(
                ! empty($validated['type']),
                fn (Builder $query): Builder => $query->where('request_type', $validated['type']),
            )
            ->orderByRaw("CASE WHEN request_status = 'Pending' THEN 0 ELSE 1 END")
            ->orderByDesc('requested_at')
            ->paginate(10)
            ->appends($request->query());

        return view('membership-requests.index', [
            'routePrefix' => $routePrefix,
            'requests' => $requests,
            'status' => $validated['status'] ?? '',
            'type' => $validated['type'] ?? '',
        ]);
    }

    public function memberRequests(Request $request): View
    {
        $member = $this->memberForUser($request);
        $requests = $member->membershipRequests()
            ->with(['plan', 'membership', 'reviewer'])
            ->orderByDesc('requested_at')
            ->paginate(10);

        return view('membership-requests.member-index', [
            'requests' => $requests,
        ]);
    }

    public function review(MembershipRequest $membershipRequest): View
    {
        abort_if($membershipRequest->request_status !== 'Pending', 409);

        $membershipRequest->load(['member.user', 'plan', 'membership']);

        return view('membership-requests.review', [
            'membershipRequest' => $membershipRequest,
        ]);
    }

    public function approve(
        Request $request,
        MembershipRequest $membershipRequest,
        MembershipActivationService $activationService,
        MembershipService $membershipService,
    ): RedirectResponse {
        $validated = $request->validate([
            'payment_confirmed' => ['required', 'accepted'],
            'payment_method' => ['required', Rule::in(['Cash', 'GCash', 'Card', 'Other'])],
            'reference_number' => ['nullable', 'string', 'max:150'],
            'payment_notes' => ['nullable', 'string', 'max:5000'],
            'decision_reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $createdMembership = DB::transaction(function () use ($request, $membershipRequest, $membershipService, $activationService, $validated): Membership {
            $membership = $membershipService->approveRequest($membershipRequest, $request->user(), $validated, $activationService);
            ActivityLog::record($request, 'Membership request approved', 'Membership request', ActivityLog::details([
                'Request status' => 'Approved',
                ...$this->membershipDetails($membership, $validated['payment_method']),
                ...(isset($validated['decision_reason']) ? ['Decision reason' => $validated['decision_reason']] : []),
            ]), $membershipRequest);

            return $membership;
        });
        /*
        DB::transaction(function () use (
            $membershipRequest,
            $request,
            $validated,
            $activationService,
        ): Membership {
            $lockedRequest = MembershipRequest::query()
                ->whereKey($membershipRequest->request_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->request_status !== 'Pending') {
                abort(409, 'This membership request has already been reviewed.');
            }

            $member = Member::query()->findOrFail($lockedRequest->member_id);
            $plan = MembershipPlan::query()->findOrFail($lockedRequest->plan_id);
            $renewalOf = $lockedRequest->request_type === 'Renewal'
                ? Membership::query()->findOrFail($lockedRequest->membership_id)
                : null;

            $createdMembership = $activationService->activate(
                $member,
                $plan,
                $request->user(),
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
            $lockedRequest->reviewed_by = $request->user()->user_id;
            $lockedRequest->reviewed_at = now();
            $lockedRequest->decision_reason = $validated['decision_reason'] ?? null;
            $lockedRequest->save();

            return $createdMembership;
        }); */

        return redirect()
            ->route($this->routePrefix($request).'memberships.show', $createdMembership)
            ->with('success', 'Request approved; the membership and payment were recorded.');
    }

    public function reject(Request $request, MembershipRequest $membershipRequest, MembershipService $membershipService): RedirectResponse
    {
        $validated = $request->validate([
            'decision_reason' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $membershipRequest, $membershipService, $validated): void {
            $membershipService->rejectRequest($membershipRequest, $request->user(), $validated['decision_reason'] ?? null);
            $member = $membershipRequest->member;
            ActivityLog::record($request, 'Membership request rejected', 'Membership request', ActivityLog::details([
                'Member' => trim($member->first_name.' '.$member->last_name),
                'Requested plan' => $membershipRequest->plan->plan_name,
                'Request status' => 'Rejected',
                ...(isset($validated['decision_reason']) ? ['Decision reason' => $validated['decision_reason']] : []),
            ]), $membershipRequest);
        });
        /*
        DB::transaction(function () use ($membershipRequest, $request, $validated): void {
            $lockedRequest = MembershipRequest::query()
                ->whereKey($membershipRequest->request_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->request_status !== 'Pending') {
                abort(409, 'This membership request has already been reviewed.');
            }

            $lockedRequest->request_status = 'Rejected';
            $lockedRequest->reviewed_by = $request->user()->user_id;
            $lockedRequest->reviewed_at = now();
            $lockedRequest->decision_reason = $validated['decision_reason'] ?? null;
            $lockedRequest->save();
        }); */

        return redirect()
            ->route($this->routePrefix($request).'membership-requests.index')
            ->with('success', 'Membership request rejected.');
    }

    private function membershipDetails(Membership $membership, string $paymentMethod): array
    {
        $member = $membership->member;

        return [
            'Member' => trim($member->first_name.' '.$member->last_name),
            'Plan' => $membership->plan_name_snapshot,
            'Starts' => $membership->start_date->format('M j, Y'),
            'Ends' => $membership->end_date->format('M j, Y'),
            'Membership status' => $membership->display_status,
            'Amount paid' => '₱'.number_format((float) $membership->plan_price_snapshot, 2),
            'Payment method' => $paymentMethod,
        ];
    }

    private function memberForUser(Request $request): Member
    {
        return Member::query()
            ->where('user_id', $request->user()->user_id)
            ->firstOrFail();
    }

    private function ensureMemberCanRequest(Member $member): void
    {
        if ($member->member_status !== 'Active') {
            throw ValidationException::withMessages([
                'member_id' => 'Only active members can submit membership requests.',
            ]);
        }
    }

    private function ensurePlanIsActive(MembershipPlan $plan): void
    {
        if ($plan->plan_status !== 'Active') {
            throw ValidationException::withMessages([
                'plan_id' => 'Only active membership plans can be requested.',
            ]);
        }
    }

    private function ensureNoCurrentOrUpcomingMembership(Member $member): void
    {
        $hasCurrentOrUpcomingMembership = $member->memberships()
            ->where('membership_status', 'Active')
            ->whereDate('end_date', '>=', today()->toDateString())
            ->lockForUpdate()
            ->exists();

        if ($hasCurrentOrUpcomingMembership) {
            throw ValidationException::withMessages([
                'plan_id' => 'You already have an active or upcoming membership. Submit a renewal request instead.',
            ]);
        }
    }

    private function routePrefix(Request $request): string
    {
        return str_starts_with((string) $request->route()->getName(), 'staff.')
            ? 'staff.'
            : 'admin.';
    }
}
