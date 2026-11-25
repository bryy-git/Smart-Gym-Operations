@extends($routePrefix === 'staff.' ? 'layouts.staff' : 'layouts.admin')

@section('title', 'Membership Requests')

@section('content')
@php
    $filtered = $status !== '' || $type !== '';
@endphp
<x-record-page title="Membership Requests" description="Review new purchases and renewals submitted by members.">
    <x-record-table id="membership-request-records" heading="Request queue" noun="request" :records="$requests" :filtered="$filtered"
        class="admin-wide-table" :columns="['Member', 'Type', 'Plan', 'Member note', 'Requested', 'Status', 'Review']"
        :empty="$filtered ? 'No membership requests match these filters.' : 'No membership requests have been submitted yet.'">
        <x-slot:filters>
            <form class="record-directory-filters js-loading-form" method="GET" action="{{ route($routePrefix.'membership-requests.index') }}" aria-label="Filter membership requests">
                <div>
                    <label for="status">Request status</label>
                    <select id="status" name="status">
                        <option value="">All statuses</option>
                        @foreach (['Pending', 'Approved', 'Rejected'] as $option)
                            <option value="{{ $option }}" @selected($status === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="type">Request type</label>
                    <select id="type" name="type">
                        <option value="">All types</option>
                        @foreach (['Purchase', 'Renewal'] as $option)
                            <option value="{{ $option }}" @selected($type === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="record-directory-filter-actions">
                    <button class="record-directory-button" type="submit">Apply filters</button>
                    @if ($filtered)
                        <a href="{{ route($routePrefix.'membership-requests.index') }}">Clear filters</a>
                    @endif
                </div>
            </form>
        </x-slot:filters>
        @foreach ($requests as $membershipRequest)
            <tr role="row">
                <th scope="row" role="rowheader" class="record-directory-identity">
                    <strong>{{ $membershipRequest->member->first_name }} {{ $membershipRequest->member->last_name }}</strong>
                    <span>{{ $membershipRequest->member->user->email }}</span>
                </th>
                <x-record-cell label="Type">{{ $membershipRequest->request_type }}</x-record-cell>
                <x-record-cell label="Plan">{{ $membershipRequest->plan?->plan_name ?? 'Unavailable' }}</x-record-cell>
                <x-record-cell label="Member note">{{ filled($membershipRequest->request_reason) ? $membershipRequest->request_reason : 'N/A' }}</x-record-cell>
                <x-record-cell label="Requested"><time datetime="{{ $membershipRequest->requested_at->toIso8601String() }}">{{ $membershipRequest->requested_at->format('M j, Y g:i A') }}</time></x-record-cell>
                <x-record-cell label="Status"><span @class(['record-directory-status', 'record-directory-status-attention' => $membershipRequest->request_status === 'Pending'])>{{ $membershipRequest->request_status }}</span></x-record-cell>
                <x-record-cell class="record-directory-row-actions" label="Review">
                    @if ($membershipRequest->request_status === 'Pending')
                        <div><a href="{{ route($routePrefix.'membership-requests.review', $membershipRequest) }}">Review</a></div>
                    @else
                        {{ filled($membershipRequest->decision_reason) ? $membershipRequest->decision_reason : 'Reviewed' }}
                    @endif
                </x-record-cell>
            </tr>
        @endforeach
    </x-record-table>
</x-record-page>
@endsection
