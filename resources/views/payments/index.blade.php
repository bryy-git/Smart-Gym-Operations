@extends($routePrefix === 'staff.' ? 'layouts.staff' : 'layouts.admin')

@section('title', 'Payments')

@section('content')
@php
    $filtered = $search !== '' || $method !== '';
@endphp
<x-record-page title="Payments" description="Find recorded payments and open their membership and refund details.">
    <x-slot:actions>
        <a class="record-directory-button record-directory-primary" href="{{ route($routePrefix.'payments.create') }}">Record Payment</a>
    </x-slot:actions>
    <x-record-table id="payment-records" heading="Payment records" noun="payment" :records="$payments" :filtered="$filtered"
        class="admin-wide-table" :columns="['Member', 'Received', 'Membership', 'Amount', 'Method', 'Reference', 'Actions']"
        :empty="$filtered ? 'No payments match this filter.' : 'No payments have been recorded yet.'">
        <x-slot:filters>
            <form class="record-directory-filters js-loading-form" method="GET" action="{{ route($routePrefix.'payments.index') }}" aria-label="Filter payments">
                <div class="record-directory-search">
                    <label for="search">Search payments</label>
                    <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Member, email, plan, or reference">
                </div>
                <div>
                    <label for="method">Payment method</label>
                    <select id="method" name="method">
                        <option value="">All methods</option>
                        @foreach (['Cash', 'GCash', 'Card', 'Other'] as $option)
                            <option value="{{ $option }}" @selected($method === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="record-directory-filter-actions">
                    <button class="record-directory-button" type="submit">Apply filters</button>
                    @if ($filtered)
                        <a href="{{ route($routePrefix.'payments.index') }}">Clear filters</a>
                    @endif
                </div>
            </form>
        </x-slot:filters>
        @foreach ($payments as $payment)
            <tr role="row">
                <th scope="row" role="rowheader" class="record-directory-identity">
                    <strong>{{ $payment->membership->member->first_name }} {{ $payment->membership->member->last_name }}</strong>
                    <span>{{ $payment->membership->member->user->email }}</span>
                </th>
                <x-record-cell label="Received"><time datetime="{{ $payment->payment_date->toIso8601String() }}">{{ $payment->payment_date->format('M j, Y g:i A') }}</time></x-record-cell>
                <x-record-cell label="Membership">{{ $payment->membership->plan_name_snapshot }}</x-record-cell>
                <x-record-cell label="Amount"><strong class="record-money">&#8369;{{ number_format((float) $payment->amount, 2) }}</strong></x-record-cell>
                <x-record-cell label="Method">{{ $payment->payment_method }}</x-record-cell>
                <x-record-cell label="Reference">{{ filled($payment->reference_number) ? $payment->reference_number : 'N/A' }}</x-record-cell>
                <x-record-cell class="record-directory-row-actions"><div><a href="{{ route($routePrefix.'payments.show', $payment) }}" aria-label="View payment {{ $payment->payment_id }}">View</a></div></x-record-cell>
            </tr>
        @endforeach
    </x-record-table>
</x-record-page>
@endsection
