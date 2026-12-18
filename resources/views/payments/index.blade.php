@extends($routePrefix === 'staff.' ? 'layouts.staff' : 'layouts.admin')

@section('title', 'Payments')

@section('content')
@php
    $filtered = $search !== '' || $method !== '' || $dateFrom !== '' || $dateTo !== '';
    $formatDate = fn (string $date) => \Illuminate\Support\Carbon::parse($date)->format('M j, Y');
@endphp
<x-record-page title="Payments" description="Find recorded payments and review their details.">
    <dl class="record-directory-summary payment-total-summary" aria-label="Payment totals">
        <div><dt>Member payments</dt><dd class="record-money">&#8369;{{ number_format($memberPaymentTotal, 2) }}</dd></div>
        <div><dt>Walk-in payments</dt><dd class="record-money">&#8369;{{ number_format($walkInPaymentTotal, 2) }}</dd></div>
        <div><dt>Total payments</dt><dd class="record-money">&#8369;{{ number_format($totalPaymentTotal, 2) }}</dd></div>
    </dl>
    <x-slot:actions>
        <div class="record-directory-actions">
            <button class="record-directory-button" type="button" aria-haspopup="dialog" aria-controls="payment-pdf-dialog" data-open-payment-pdf>Download PDF</button>
        </div>
    </x-slot:actions>
    <dialog id="payment-pdf-dialog" class="record-directory-panel payment-pdf-dialog" aria-labelledby="payment-pdf-title" aria-describedby="payment-pdf-description">
        <form class="record-directory-toolbar" method="GET" action="{{ route($routePrefix.'payments.download-pdf') }}" data-turbo="false">
            <div class="record-directory-list-heading"><h2 id="payment-pdf-title">Download payments PDF</h2></div>
            <p id="payment-pdf-description" class="record-directory-meta">Choose the payment dates in Philippine time. Leave both dates blank to include all dates.</p>
            @if ($search !== '')
                <input type="hidden" name="search" value="{{ $search }}">
            @endif
            @if ($method !== '')
                <input type="hidden" name="method" value="{{ $method }}">
            @endif
            <div class="record-directory-fields">
                <label for="payment-pdf-date-from">Date from
                    <input id="payment-pdf-date-from" name="date_from" type="date" value="{{ $dateFrom }}" autofocus>
                </label>
                <label for="payment-pdf-date-to">Date to
                    <input id="payment-pdf-date-to" name="date_to" type="date" value="{{ $dateTo }}">
                </label>
            </div>
            <div class="record-directory-actions">
                <button class="record-directory-button" type="button" data-cancel-payment-pdf>Cancel</button>
                <button class="record-directory-button record-directory-primary" type="submit">Download PDF</button>
            </div>
        </form>
    </dialog>
    <x-record-table id="payment-records" heading="Payment records" noun="payment" :records="$payments" :filtered="$filtered"
        class="admin-wide-table" :columns="['Member', 'Received (PHT)', 'Membership', 'Amount', 'Method', 'Reference', 'Actions']"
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
        @if ($planCounts !== null)
            <x-slot:summary>
                <section class="record-directory-toolbar payment-plan-summary" aria-labelledby="payment-plan-summary-heading">
                    <div class="record-directory-list-heading">
                        <h3 id="payment-plan-summary-heading">Memberships by plan</h3>
                        <span>{{ $filtered ? 'Based on matching payments' : 'Based on recorded payments' }}</span>
                    </div>
                    @if ($planCounts->isEmpty())
                        <p>{{ $filtered ? 'No memberships match these payment filters.' : 'No memberships with recorded payments yet.' }}</p>
                    @else
                        <dl class="record-directory-summary payment-plan-counts">
                            @foreach ($planCounts as $plan)
                                <div>
                                    <dt>{{ $plan->plan_name }}</dt>
                                    <dd>{{ number_format($plan->membership_count) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                </section>
            </x-slot:summary>
        @endif
        @foreach ($payments as $payment)
            <tr role="row">
                <th scope="row" role="rowheader" class="record-directory-identity">
                    @if ($payment->membership)<strong>{{ $payment->membership->member->first_name }} {{ $payment->membership->member->last_name }}</strong><span>{{ $payment->membership->member->user->email }}</span><small>Member</small>@else<strong>{{ $payment->walkIn->first_name }} {{ $payment->walkIn->last_name }}</strong><span>{{ $payment->walkIn->address }}</span><small>Walk-in</small>@endif
                </th>
                <x-record-cell label="Received (PHT)"><time datetime="{{ $payment->payment_date->toIso8601String() }}">{{ $payment->localPaymentDate()->format('M j, Y g:i A') }}</time></x-record-cell>
                <x-record-cell label="Membership">{{ $payment->membership?->plan_name_snapshot ?? 'Walk-in day pass' }}</x-record-cell>
                <x-record-cell label="Amount"><strong class="record-money">&#8369;{{ number_format((float) $payment->amount, 2) }}</strong></x-record-cell>
                <x-record-cell label="Method">{{ $payment->payment_method }}</x-record-cell>
                <x-record-cell label="Reference">{{ filled($payment->reference_number) ? $payment->reference_number : 'N/A' }}</x-record-cell>
                <x-record-cell class="record-directory-row-actions"><div><a href="{{ route($routePrefix.'payments.show', $payment) }}" aria-label="View payment {{ $payment->payment_id }}">View</a></div></x-record-cell>
            </tr>
        @endforeach
    </x-record-table>
</x-record-page>
@endsection
