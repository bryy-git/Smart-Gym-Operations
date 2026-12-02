@extends($routePrefix === 'staff.' ? 'layouts.staff' : 'layouts.admin')

@section('title', 'Payments')

@section('content')
@php
    $filtered = $search !== '' || $method !== '' || $dateFrom !== '' || $dateTo !== '';
    $formatDate = fn (string $date) => \Illuminate\Support\Carbon::parse($date)->format('M j, Y');
@endphp
<x-record-page title="Payments" description="Find recorded payments and open their membership and refund details.">
    <x-slot:actions>
        <div class="record-directory-actions">
            <a class="record-directory-button" data-turbo="false" href="{{ route($routePrefix.'payments.download-pdf', $paymentFilters) }}">Download PDF</a>
            <a class="record-directory-button record-directory-primary" href="{{ route($routePrefix.'payments.create') }}">Record Payment</a>
        </div>
    </x-slot:actions>
    <x-record-table id="payment-records" heading="Payment records" noun="payment" :records="$payments" :filtered="$filtered"
        class="admin-wide-table" :columns="['Member', 'Received', 'Membership', 'Amount', 'Method', 'Reference', 'Actions']"
        :empty="$filtered ? 'No payments match this filter.' : 'No payments have been recorded yet.'">
        <x-slot:filters>
            <form class="record-directory-filters js-loading-form" method="GET" action="{{ route($routePrefix.'payments.index') }}" aria-label="Filter payments" data-payment-filters>
                <div class="record-directory-search">
                    <label for="search">Search payments</label>
                    <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Member, email, plan, or reference">
                </div>
                <div>
                    <label for="method">Payment method</label>
                    <select id="method" name="method">
                        <option value="" @selected($method === '')>All methods</option>
                        @foreach (['Cash', 'GCash', 'Card', 'Other'] as $option)
                            <option value="{{ $option }}" @selected($method === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <details class="payment-date-range">
                    <summary class="record-directory-button">
                        @if ($dateFrom !== '' || $dateTo !== '')
                            <span class="visually-hidden">Date range</span>
                        @endif
                        @if ($dateFrom !== '' && $dateTo !== '')
                            {{ $dateFrom === $dateTo ? $formatDate($dateFrom) : $formatDate($dateFrom).' – '.$formatDate($dateTo) }}
                        @elseif ($dateFrom !== '')
                            From {{ $formatDate($dateFrom) }}
                        @elseif ($dateTo !== '')
                            Through {{ $formatDate($dateTo) }}
                        @else
                            Date range
                        @endif
                    </summary>
                    <div class="payment-date-range-fields">
                        <label for="date_from">Date from
                            <input id="date_from" name="date_from" type="date" value="{{ $dateFrom }}">
                        </label>
                        <label for="date_to">Date to
                            <input id="date_to" name="date_to" type="date" value="{{ $dateTo }}">
                        </label>
                    </div>
                </details>
                <div class="record-directory-filter-actions">
                    <button class="record-directory-button" type="submit">Apply filters</button>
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
