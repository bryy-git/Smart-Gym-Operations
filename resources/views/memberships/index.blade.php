@extends($routePrefix === 'staff.' ? 'layouts.staff' : 'layouts.admin')

@section('title', 'Memberships')

@section('content')
@php
    $hasFilters = $search !== '' || $status !== '';
@endphp
<div class="record-directory memberships-directory">
    <header class="record-directory-heading">
        <div>
            <h1>Memberships</h1>
            <p>See when coverage ends for each member, including consecutive renewals.</p>
        </div>
        <a class="record-directory-button record-directory-primary" href="{{ route($routePrefix.'memberships.assign.create') }}">Assign paid membership</a>
    </header>

    <dl class="record-directory-summary" aria-label="Membership term overview">
        <div><dt>Active terms</dt><dd>{{ number_format($activeMembershipCount) }}</dd></div>
        <div><dt>Upcoming terms</dt><dd>{{ number_format($upcomingMembershipCount) }}</dd></div>
        <div><dt>Expiring within 7 days</dt><dd>{{ number_format($expiringMembershipCount) }}</dd></div>
    </dl>

    <section class="record-directory-panel" aria-labelledby="membership-terms-heading">
        <div class="record-directory-toolbar">
            <div class="record-directory-list-heading">
                <h2 id="membership-terms-heading">Membership directory</h2>
                <span>{{ number_format($memberships->total()) }} {{ Str::plural('member', $memberships->total()) }}{{ $hasFilters ? ' found' : '' }}</span>
            </div>
            <form class="record-directory-filters js-loading-form" method="GET" action="{{ route($routePrefix.'memberships.index') }}" aria-label="Filter membership terms">
                <div class="record-directory-search">
                    <label for="search">Search</label>
                    <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Member, email, or plan">
                </div>
                <div>
                    <label for="status">Term status</label>
                    <select id="status" name="status">
                        <option value="" @selected($status === '')>All statuses</option>
                        @foreach (['Active' => 'Active', 'Upcoming' => 'Upcoming', 'Expiring' => 'Expiring within 7 days', 'Expired' => 'Expired', 'Suspended' => 'Suspended'] as $value => $label)
                            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="record-directory-filter-actions">
                    <button class="record-directory-button" type="submit" data-loading-label="Filtering...">Apply filters</button>
                    @if ($hasFilters)
                        <a href="{{ route($routePrefix.'memberships.index') }}">Clear filters</a>
                    @endif
                </div>
            </form>
        </div>

        @if ($memberships->isEmpty())
            <div class="record-directory-empty">
                @if ($memberships->total() > 0)
                    <p><strong>No members on this page.</strong></p>
                    <a href="{{ $memberships->url(1) }}">Go to the first page</a>
                @elseif ($hasFilters)
                    <p><strong>No memberships match this filter.</strong></p>
                    <p>Try a different search or term status.</p>
                @else
                    <p><strong>No memberships have been assigned yet.</strong></p>
                    <a href="{{ route($routePrefix.'memberships.assign.create') }}">Assign a paid membership</a>
                @endif
            </div>
        @else
            <table class="record-directory-table" role="table" aria-labelledby="membership-terms-heading">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">Member</th>
                        <th scope="col" role="columnheader">Plan at start</th>
                        <th scope="col" role="columnheader">Expiration</th>
                        <th scope="col" role="columnheader">Term status</th>
                        <th scope="col" role="columnheader">Actions</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                @foreach ($memberships as $coverage)
                    @continue($coverage === null)
                    @php
                        $membership = $coverage['term'];
                        $end = $coverage['end'];
                        $member = $membership->member;
                        $name = trim($member->first_name.' '.$member->last_name);
                        $termStatus = $membership->display_status;
                    @endphp
                    <tr role="row">
                        <th scope="row" role="rowheader" class="record-directory-identity">
                            <a href="{{ route($routePrefix.'members.show', $member) }}">{{ $name }}</a>
                            <span>{{ $member->user->email }}</span>
                        </th>
                        <td role="cell">
                            <span class="record-directory-mobile-label" aria-hidden="true">Plan at start</span>
                            <strong>{{ $membership->plan_name_snapshot }}</strong>
                            <span class="memberships-directory-plan-details">&#8369;{{ number_format((float) $membership->plan_price_snapshot, 2) }} &middot; {{ number_format($membership->plan_duration_snapshot) }} {{ Str::plural('day', $membership->plan_duration_snapshot) }}</span>
                        </td>
                        <td role="cell" class="memberships-directory-dates">
                            <span class="memberships-directory-plan-details">{{ match ($termStatus) {
                                'Expired' => 'Expired on',
                                'Suspended' => 'Scheduled end',
                                default => 'Expires on',
                            } }}</span>
                            <strong><time datetime="{{ $end->toDateString() }}">{{ $end->format('M j, Y') }}</time></strong>
                            @if ($end->gt($membership->end_date))
                                <span class="memberships-directory-plan-details"></span>
                            @endif
                            <span class="memberships-directory-plan-details">Start date <time datetime="{{ $membership->start_date->toDateString() }}">{{ $membership->start_date->format('M j, Y') }}</time></span>
                        </td>
                        <td role="cell">
                            <span class="record-directory-mobile-label" aria-hidden="true">Term status</span>
                            <span @class(['record-directory-status', 'record-directory-status-active' => $termStatus === 'Active'])>{{ $termStatus }}</span>
                        </td>
                        <td role="cell" class="record-directory-row-actions">
                            <div>
                                <a href="{{ route($routePrefix.'members.show', $member) }}#member-memberships-title"
                                    aria-label="View membership history for {{ $name }}">View history</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>

            @if ($memberships->hasPages())
                <div class="record-directory-pagination">{{ $memberships->links() }}</div>
            @endif
        @endif
    </section>
</div>
@endsection
