@extends('layouts.admin')

@section('title', 'Refund Requests')

@section('content')
<x-record-page title="Refund Requests" description="Review pending refunds and track payment adjustments.">
    <x-record-table id="refund-records" heading="Refund queue" noun="request" :records="$refunds" :filtered="$status !== ''"
        class="admin-wide-table" :columns="['Member and payment', 'Requested by', 'Reason', 'Requested', 'Approved', 'Status', 'Actions']"
        :empty="$status !== '' ? 'No refund requests match this filter.' : 'No refund requests have been submitted yet.'">
        <x-slot:filters>
            <form class="record-directory-filters js-loading-form" method="GET" action="{{ route('admin.refunds.index') }}" aria-label="Filter refunds">
                <div>
                    <label for="status">Refund status</label>
                    <select id="status" name="status">
                        <option value="">All statuses</option>
                        @foreach (['Pending', 'Approved', 'Rejected'] as $option)
                            <option value="{{ $option }}" @selected($status === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="record-directory-filter-actions">
                    <button class="record-directory-button" type="submit">Apply filter</button>
                    @if ($status !== '')
                        <a href="{{ route('admin.refunds.index') }}">Clear filter</a>
                    @endif
                </div>
            </form>
        </x-slot:filters>
        @foreach ($refunds as $refund)
            <tr role="row">
                <th scope="row" role="rowheader" class="record-directory-identity">
                    <strong>{{ $refund->payment->membership->member->first_name }} {{ $refund->payment->membership->member->last_name }}</strong>
                    <span><a href="{{ route('admin.payments.show', $refund->payment) }}">Payment #{{ $refund->payment_id }}</a></span>
                </th>
                <x-record-cell label="Requested by">{{ $refund->requester->first_name }} {{ $refund->requester->last_name }}</x-record-cell>
                <x-record-cell label="Reason">{{ $refund->reason }}</x-record-cell>
                <x-record-cell label="Requested"><strong class="record-money">&#8369;{{ number_format((float) $refund->requested_amount, 2) }}</strong></x-record-cell>
                <x-record-cell label="Approved">
                    @if ($refund->approved_amount === null)
                        N/A
                    @else
                        <span class="record-money">&#8369;{{ number_format((float) $refund->approved_amount, 2) }}</span>
                    @endif
                </x-record-cell>
                <x-record-cell label="Status"><span @class(['record-directory-status', 'record-directory-status-attention' => $refund->refund_status === 'Pending'])>{{ $refund->refund_status }}</span></x-record-cell>
                <x-record-cell class="record-directory-row-actions">
                    <div>
                        @if ($refund->refund_status === 'Pending')
                            <a href="{{ route('admin.refunds.review', $refund) }}">Review</a>
                        @else
                            <a href="{{ route('admin.refunds.show', $refund) }}">View</a>
                        @endif
                    </div>
                </x-record-cell>
            </tr>
        @endforeach
    </x-record-table>
</x-record-page>
@endsection
