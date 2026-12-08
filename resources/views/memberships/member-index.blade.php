@extends('layouts.account')

@section('title', 'My Memberships')

@section('content')
<div class="member-memberships">
    <header class="member-memberships-heading">
        <div>
            <h1>My Memberships</h1>
            <p>Review your membership history and track purchase or renewal requests.</p>
        </div>
        <a class="button" href="{{ route('member.plans.index') }}">Browse Active Plans</a>
    </header>

@if ($canRequestRenewal && $latestMembership && $plans->isNotEmpty())
    <section class="member-memberships-panel" aria-labelledby="renewal-heading">
        <h2 id="renewal-heading">Request a Renewal</h2>
        <p><strong>{{ $latestMembership->plan_name_snapshot }}</strong> · Ends {{ $latestMembership->end_date->format('M j, Y') }}</p>
        @if ($latestMembership->display_status === 'Expired')
            <p>Your renewal starts on the payment date after staff approve your request.</p>
        @else
            <p>Once approved, your renewal is scheduled to start on {{ $latestMembership->end_date->copy()->addDay()->format('M j, Y') }} if payment is recorded by the current end date.</p>
        @endif
        <form class="member-renewal-form" method="POST" action="{{ route('member.memberships.renew', $latestMembership) }}">
            @csrf
            <div class="field">
                <label for="renewal_plan_id">Plan</label>
                <select id="renewal_plan_id" name="plan_id" required>
                    <option value="">Select an active plan</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->plan_id }}" @selected((string) old('plan_id') === (string) $plan->plan_id)>
                            {{ $plan->plan_name }} · {{ $plan->duration_days }} days · ₱{{ number_format((float) $plan->price, 2) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="renewal_reason">Note (optional)</label>
                <textarea id="renewal_reason" name="request_reason" rows="2" maxlength="2000">{{ old('request_reason') }}</textarea>
            </div>
            <button class="button" type="submit">Request Renewal</button>
        </form>
    </section>
@elseif ($latestMembership?->membership_status === 'Suspended')
    <div class="member-memberships-panel member-memberships-notice">Contact gym staff to renew a suspended membership.</div>
@elseif ($latestMembership && ! $canRequestRenewal)
    <div class="member-memberships-panel member-memberships-notice">A renewal request for your latest membership is already pending or approved.</div>
@endif

<section class="member-memberships-panel" aria-labelledby="membership-history-heading">
    <h2 id="membership-history-heading">Membership History</h2>
    @if ($focusedMembershipId !== null)
        <p><a href="{{ route('member.memberships.index') }}#membership-history-heading">View full membership history</a></p>
    @endif
    @if ($memberships->isEmpty())
        <p class="member-memberships-empty">No membership records are available.</p>
    @else
        <div class="table-scroll" role="region" aria-labelledby="membership-history-heading" tabindex="0">
            <table class="member-memberships-table">
                <thead><tr><th scope="col">Plan</th><th scope="col">Dates</th><th scope="col">Status</th><th scope="col">Paid</th></tr></thead>
                <tbody>
                @foreach ($memberships as $membership)
                    <tr>
                        <td><strong>{{ $membership->plan_name_snapshot }}</strong><small>₱{{ number_format((float) $membership->plan_price_snapshot, 2) }} · {{ $membership->plan_duration_snapshot }} days</small></td>
                        <td>{{ $membership->start_date->format('M j, Y') }} &#8211; {{ $membership->end_date->format('M j, Y') }}</td>
                        <td><span class="membership-record-status" data-status="{{ strtolower($membership->display_status) }}">{{ $membership->display_status }}</span></td>
                        <td class="membership-record-amount">₱{{ number_format((float) ($membership->paid_total ?? 0), 2) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $memberships->links() }}</div>
    @endif
</section>

<section class="member-memberships-panel" aria-labelledby="membership-requests-heading">
    <h2 id="membership-requests-heading">My Requests</h2>
    @if ($requests->isEmpty())
        <p class="member-memberships-empty">No purchase or renewal requests have been submitted.</p>
    @else
        <div class="table-scroll" role="region" aria-labelledby="membership-requests-heading" tabindex="0">
            <table class="member-memberships-table">
                <thead><tr><th scope="col">Type</th><th scope="col">Plan</th><th scope="col">Note</th><th scope="col">Requested</th><th scope="col">Status</th><th scope="col">Decision</th></tr></thead>
                <tbody>
                @foreach ($requests as $membershipRequest)
                    <tr>
                        <td>{{ $membershipRequest->request_type }}</td>
                        <td>{{ $membershipRequest->plan?->plan_name ?? 'Unavailable' }}</td>
                        <td>{{ filled($membershipRequest->request_reason) ? $membershipRequest->request_reason : 'N/A' }}</td>
                        <td>{{ $membershipRequest->requested_at->format('M j, Y g:i A') }}</td>
                        <td><span class="membership-record-status" data-status="{{ strtolower($membershipRequest->request_status) }}">{{ $membershipRequest->request_status }}</span></td>
                        <td>{{ filled($membershipRequest->decision_reason) ? $membershipRequest->decision_reason : 'N/A' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $requests->links() }}</div>
    @endif
</section>
</div>
@endsection


