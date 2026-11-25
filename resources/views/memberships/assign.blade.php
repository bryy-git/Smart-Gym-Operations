@extends($routePrefix === 'staff.' ? 'layouts.staff' : 'layouts.admin')

@section('title', 'Assign Paid Membership')

@section('content')
<h1>Assign Paid Membership</h1>
<section class="card">
    <p>The selected plan's full price is recorded for the member who paid. If they have an eligible membership, its latest term is used automatically for renewal.</p>
    @if ($members->isEmpty())
        <p class="warning">No active member accounts are available for assignment.</p>
    @elseif ($plans->isEmpty())
        <p class="warning">No active membership plans are available.</p>
    @else
        <form class="js-loading-form" data-membership-assignment method="POST" action="{{ route($routePrefix.'memberships.assign') }}">
            @csrf
            <input type="hidden" name="expected_membership_id" value="{{ $selectedMember ? ($selectedMember->memberships_max_membership_id ?? 0) : '' }}">
            <div class="field">
                <label for="member_id">Member</label>
                @if ($selectedMember)
                    <input type="hidden" name="member_id" value="{{ $selectedMember->member_id }}">
                    <div class="selected-record">{{ $selectedMember->first_name }} {{ $selectedMember->last_name }} <span>{{ $selectedMember->user->email }}</span></div>
                    @if ($selectedMembership && $selectedMembership->membership_status !== 'Suspended')
                        <p class="muted">Renewing {{ $selectedMembership->plan_name_snapshot }} (end date {{ $selectedMembership->end_date->format('M j, Y') }}).</p>
                    @endif
                @else
                    <select id="member_id" name="member_id" data-assignment-member required>
                        <option value="">Select a member</option>
                        @foreach ($members as $member)
                            <option value="{{ $member->member_id }}" data-latest-membership="{{ $member->memberships_max_membership_id ?? 0 }}" @selected((string) old('member_id') === (string) $member->member_id)>
                                {{ $member->first_name }} {{ $member->last_name }} &#8212; {{ $member->user->email }}
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>
            <div class="field">
                <label for="plan_id">Active Plan</label>
                <select id="plan_id" name="plan_id" required>
                    <option value="">Select a plan</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->plan_id }}" @selected((string) old('plan_id') === (string) $plan->plan_id)>
                            {{ $plan->plan_name }} &#8212; {{ $plan->duration_days }} days &#8212; {{ number_format((float) $plan->price, 2) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="payment_method">Payment Method</label>
                <select id="payment_method" name="payment_method" required>
                    <option value="">Select a method</option>
                    @foreach (['Cash', 'GCash', 'Card', 'Other'] as $method)
                        <option value="{{ $method }}" @selected(old('payment_method') === $method)>{{ $method }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="reference_number">Reference Number (optional)</label>
                <input id="reference_number" name="reference_number" maxlength="150" value="{{ old('reference_number') }}">
            </div>
            <div class="field">
                <label for="payment_notes">Payment Notes (optional)</label>
                <textarea id="payment_notes" name="payment_notes" rows="3" maxlength="5000">{{ old('payment_notes') }}</textarea>
            </div>
            <div class="field">
                <label>
                    <input type="checkbox" name="payment_confirmed" value="1" required @checked(old('payment_confirmed'))>
                    I confirm that the member has paid the full price of the selected plan.
                </label>
            </div>
            <div class="button-row">
                <button type="submit">Record Payment and Assign</button>
                <a class="button secondary" href="{{ route($routePrefix.'memberships.index') }}">Cancel</a>
            </div>
        </form>
    @endif
</section>
@endsection


