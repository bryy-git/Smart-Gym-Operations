@extends($layout)

@section('title', 'Members')

@section('content')
<div class="record-directory">
    <header class="record-directory-heading">
        <div>
            <h1>Members</h1>
            <p>Manage member profiles and their accounts.</p>
        </div>
        <div class="button-row">
            <a class="record-directory-button" href="{{ route($routePrefix.'applications.index') }}">Online applications</a>
            <a class="record-directory-button record-directory-primary" href="{{ route($routePrefix.'members.create') }}">Add member</a>
        </div>
    </header>

    <dl class="record-directory-summary" aria-label="Member overview">
        <div><dt>Total members</dt><dd>{{ number_format($totalMemberCount) }}</dd></div>
        <div><dt>Active members</dt><dd>{{ number_format($activeMemberCount) }}</dd></div>
        <div><dt>Inactive members</dt><dd>{{ number_format($inactiveMemberCount) }}</dd></div>
    </dl>

    <section class="record-directory-panel" aria-labelledby="members-list-heading">
        <div class="record-directory-toolbar">
            <div class="record-directory-list-heading">
                <h2 id="members-list-heading">Member directory</h2>
                <span>{{ number_format($members->total()) }} {{ Str::plural('member', $members->total()) }}{{ $hasFilters ? ' found' : '' }}</span>
            </div>
            <form class="record-directory-filters js-loading-form" method="GET" action="{{ route($routePrefix.'members.index') }}" aria-label="Filter members">
                <div class="record-directory-search">
                    <label for="search">Search</label>
                    <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Name or email">
                </div>
                <div>
                    <label for="status">Member status</label>
                    <select id="status" name="status">
                        <option value="" @selected($status === '')>All statuses</option>
                        <option value="Active" @selected($status === 'Active')>Active</option>
                        <option value="Inactive" @selected($status === 'Inactive')>Inactive</option>
                    </select>
                </div>
                <div class="record-directory-filter-actions">
                    <button class="record-directory-button" type="submit" data-loading-label="Filtering...">Apply filters</button>
                    @if ($hasFilters)
                        <a href="{{ route($routePrefix.'members.index') }}">Clear filters</a>
                    @endif
                </div>
            </form>
        </div>

        @if ($members->isEmpty())
            <div class="record-directory-empty">
                @if ($members->total() > 0)
                    <p><strong>No members on this page.</strong></p>
                    <a href="{{ $members->url(1) }}">Go to the first page</a>
                @elseif ($hasFilters)
                    <p><strong>No search results.</strong></p>
                    <p>Try a different name, email, or status.</p>
                @else
                    <p><strong>No members have been added yet.</strong></p>
                    <a href="{{ route($routePrefix.'members.create') }}">Add your first member</a>
                @endif
            </div>
        @else
            <table class="record-directory-table" role="table" aria-labelledby="members-list-heading">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">Member</th>
                        <th scope="col" role="columnheader">Phone</th>
                        <th scope="col" role="columnheader">Member status</th>
                        <th scope="col" role="columnheader">Account status</th>
                        <th scope="col" role="columnheader">Joined</th>
                        <th scope="col" role="columnheader">Actions</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @foreach ($members as $member)
                        @php
                            $name = trim($member->first_name.' '.$member->last_name);
                            $memberStatus = $member->member_status;
                            $accountStatus = $member->user->account_status;
                            $canDeactivate = $memberStatus !== 'Inactive' || $accountStatus !== 'Disabled';
                            $canReactivate = $memberStatus !== 'Active' || $accountStatus !== 'Active';
                        @endphp
                        <tr role="row">
                            <th scope="row" role="rowheader" class="record-directory-identity">
                                <a href="{{ route($routePrefix.'members.show', $member) }}">{{ $name }}</a>
                                <span>{{ $member->user->email }}</span>
                                @if ($canDeactivate && $canReactivate)
                                    <p class="record-directory-warning">Member and user account statuses do not match.</p>
                                @endif
                            </th>
                            <td role="cell">
                                <span class="record-directory-mobile-label" aria-hidden="true">Phone</span>
                                {{ $member->phone ?: 'N/A' }}
                            </td>
                            <td role="cell">
                                <span class="record-directory-mobile-label" aria-hidden="true">Member status</span>
                                <span @class(['record-directory-status', 'record-directory-status-active' => $memberStatus === 'Active'])>{{ $memberStatus }}</span>
                            </td>
                            <td role="cell">
                                <span class="record-directory-mobile-label" aria-hidden="true">Account status</span>
                                <span @class(['record-directory-status', 'record-directory-status-active' => $accountStatus === 'Active'])>{{ $accountStatus }}</span>
                            </td>
                            <td role="cell">
                                <span class="record-directory-mobile-label" aria-hidden="true">Joined</span>
                                @if ($member->created_at)
                                    <time datetime="{{ $member->created_at->toDateString() }}">{{ $member->created_at->format('M j, Y') }}</time>
                                @else
                                    <span aria-label="Registration date unavailable">N/A</span>
                                @endif
                            </td>
                            <td role="cell" class="record-directory-row-actions">
                                <div>
                                    <a href="{{ route($routePrefix.'members.show', $member) }}" aria-label="View {{ $name }}">View</a>
                                    <a href="{{ route($routePrefix.'members.edit', $member) }}" aria-label="Edit {{ $name }}">Edit</a>
                                    @if ($canDeactivate)
                                        <a href="{{ route($routePrefix.'members.status.confirm', [$member, 'Inactive']) }}" aria-label="Deactivate {{ $name }}">Deactivate</a>
                                    @endif
                                    @if ($canReactivate)
                                        <a href="{{ route($routePrefix.'members.status.confirm', [$member, 'Active']) }}" aria-label="Reactivate {{ $name }}">Reactivate</a>
                                    @endif
                                    @if ($routePrefix === 'admin.' && ! $member->active_memberships_exists)
                                        <a class="member-delete-link" href="{{ route('admin.members.delete.confirm', $member) }}" aria-label="Delete {{ $name }}">Delete</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($members->hasPages())
                <div class="record-directory-pagination">{{ $members->links() }}</div>
            @endif
        @endif
    </section>
</div>
@endsection
