@extends($routePrefix === 'staff.' ? 'layouts.staff' : 'layouts.admin')

@section('title', 'Membership Plans')

@section('content')
<div class="record-directory plans-directory">
    <header class="record-directory-heading">
        <div>
            <h1>Membership Plans</h1>
            <p>Manage pricing and availability. Existing memberships keep their original plan details.</p>
        </div>
        <a class="record-directory-button record-directory-primary" href="{{ route($routePrefix.'membership-plans.create') }}">Add plan</a>
    </header>

    <dl class="record-directory-summary" aria-label="Plan overview">
        <div><dt>Total plans</dt><dd>{{ number_format($planCounts->sum()) }}</dd></div>
        <div><dt>Active plans</dt><dd>{{ number_format($planCounts->get('Active', 0)) }}</dd></div>
        <div><dt>Inactive plans</dt><dd>{{ number_format($planCounts->get('Inactive', 0)) }}</dd></div>
    </dl>

    <section class="record-directory-panel" aria-labelledby="plans-list-heading">
        <div class="record-directory-toolbar">
            <div class="record-directory-list-heading">
                <h2 id="plans-list-heading">Plan directory</h2>
                <span>{{ number_format($plans->total()) }} {{ Str::plural('plan', $plans->total()) }}{{ $status !== '' ? ' found' : '' }}</span>
            </div>
            <form class="record-directory-filters js-loading-form" method="GET" action="{{ route($routePrefix.'membership-plans.index') }}" aria-label="Filter membership plans">
                <div>
                    <label for="status">Plan status</label>
                    <select id="status" name="status">
                        <option value="" @selected($status === '')>All statuses</option>
                        <option value="Active" @selected($status === 'Active')>Active</option>
                        <option value="Inactive" @selected($status === 'Inactive')>Inactive</option>
                    </select>
                </div>
                <div class="record-directory-filter-actions">
                    <button class="record-directory-button" type="submit" data-loading-label="Filtering...">Apply filter</button>
                    @if ($status !== '')
                        <a href="{{ route($routePrefix.'membership-plans.index') }}">Clear filter</a>
                    @endif
                </div>
            </form>
        </div>

        @if ($plans->isEmpty())
            <div class="record-directory-empty">
                @if ($plans->total() > 0)
                    <p><strong>No plans on this page.</strong></p>
                    <a href="{{ $plans->url(1) }}">Go to the first page</a>
                @elseif ($status !== '')
                    <p><strong>No membership plans match this filter.</strong></p>
                    <p>Choose a different plan status to see more results.</p>
                @else
                    <p><strong>No membership plans have been added yet.</strong></p>
                    <a href="{{ route($routePrefix.'membership-plans.create') }}">Add your first plan</a>
                @endif
            </div>
        @else
            <table class="record-directory-table" role="table" aria-labelledby="plans-list-heading">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">Plan</th>
                        <th scope="col" role="columnheader">Duration</th>
                        <th scope="col" role="columnheader">Price</th>
                        <th scope="col" role="columnheader">Status</th>
                        <th scope="col" role="columnheader">Actions</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @foreach ($plans as $plan)
                        @php($isActive = $plan->plan_status === 'Active')
                        <tr role="row">
                            <th scope="row" role="rowheader" class="record-directory-identity">
                                <a href="{{ route($routePrefix.'membership-plans.show', $plan) }}">{{ $plan->plan_name }}</a>
                                @if ($plan->description)
                                    <span>{{ $plan->description }}</span>
                                @endif
                            </th>
                            <td role="cell">
                                <span class="record-directory-mobile-label" aria-hidden="true">Duration</span>
                                {{ number_format($plan->duration_days) }} {{ Str::plural('day', $plan->duration_days) }}
                            </td>
                            <td role="cell">
                                <span class="record-directory-mobile-label" aria-hidden="true">Price</span>
                                <span class="plans-directory-price">&#8369;{{ number_format((float) $plan->price, 2) }}</span>
                            </td>
                            <td role="cell">
                                <span class="record-directory-mobile-label" aria-hidden="true">Status</span>
                                <span @class(['record-directory-status', 'record-directory-status-active' => $isActive])>{{ $plan->plan_status }}</span>
                            </td>
                            <td role="cell" class="record-directory-row-actions">
                                <div>
                                    <a href="{{ route($routePrefix.'membership-plans.edit', $plan) }}" aria-label="Edit {{ $plan->plan_name }}">Edit</a>
                                    <form method="POST" action="{{ route($routePrefix.'membership-plans.status.update', $plan) }}"
                                        @if ($isActive)
                                            data-confirm="true" data-confirm-title="Deactivate membership plan?"
                                            data-confirm-message="Existing memberships will keep their current plan details, but this plan will no longer be available for new assignments."
                                            data-confirm-label="Deactivate"
                                        @endif>
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="plan_status" value="{{ $isActive ? 'Inactive' : 'Active' }}">
                                        <button type="submit" aria-label="{{ $isActive ? 'Deactivate' : 'Reactivate' }} {{ $plan->plan_name }}">{{ $isActive ? 'Deactivate' : 'Reactivate' }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($plans->hasPages())
                <div class="record-directory-pagination">{{ $plans->links() }}</div>
            @endif
        @endif
    </section>
</div>
@endsection
