@extends('layouts.account')

@section('title', 'My Membership Requests')

@section('content')
<x-record-page class="member-record-directory member-requests-directory" data-bs-theme="dark" title="My Membership Requests" description="Track your purchase and renewal requests and see when they’ve been reviewed.">
    <x-slot:actions>
        <a class="record-directory-button" href="{{ route('member.memberships.index') }}">Back to membership history</a>
    </x-slot:actions>

    <x-record-table id="member-request-history" heading="Request history" noun="request" :records="$requests" pagination-view="pagination::bootstrap-5"
        :columns="['Plan', 'Type', 'Requested', 'Status', 'Your note', 'Decision note']"
        empty="You haven’t submitted any purchase or renewal requests yet.">
        @foreach ($requests as $membershipRequest)
            <tr role="row">
                <th scope="row" role="rowheader" class="record-directory-identity">
                    <strong>{{ $membershipRequest->plan?->plan_name ?? 'Unavailable' }}</strong>
                </th>
                <x-record-cell label="Type">{{ $membershipRequest->request_type }}</x-record-cell>
                <x-record-cell label="Requested">
                    <time datetime="{{ $membershipRequest->requested_at->toIso8601String() }}">
                        {{ $membershipRequest->requested_at->format('M j, Y') }}
                        <span class="record-directory-meta">{{ $membershipRequest->requested_at->format('g:i A') }}</span>
                    </time>
                </x-record-cell>
                <x-record-cell label="Status">
                    <span @class(['record-directory-status', 'record-directory-status-active' => $membershipRequest->request_status === 'Approved'])>{{ $membershipRequest->request_status }}</span>
                </x-record-cell>
                <x-record-cell label="Your note">
                    <span class="record-directory-meta">{{ filled($membershipRequest->request_reason) ? $membershipRequest->request_reason : 'N/A' }}</span>
                </x-record-cell>
                <x-record-cell label="Decision note">
                    <span class="record-directory-meta">{{ filled($membershipRequest->decision_reason) ? $membershipRequest->decision_reason : 'N/A' }}</span>
                </x-record-cell>
            </tr>
        @endforeach
    </x-record-table>
</x-record-page>
@endsection


