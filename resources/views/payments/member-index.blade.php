@extends('layouts.account')

@section('title', 'Payment History')

@section('content')
<x-record-page class="member-record-directory member-payments-directory" data-bs-theme="dark" title="Payment History" description="Review your membership payments and find your receipts.">
    <x-record-table id="member-payment-records" heading="Payments" noun="payment" :records="$payments" pagination-view="pagination::bootstrap-5"
        :columns="['Membership', 'Date (PHT)', 'Amount', 'Method', 'Reference', 'Actions']" empty="No payment records are available.">
        @foreach ($payments as $payment)
            @php($paymentDate = $payment->localPaymentDate())
            <tr role="row">
                <th scope="row" role="rowheader" class="record-directory-identity">{{ $payment->membership->plan_name_snapshot }}</th>
                <x-record-cell label="Date (PHT)">
                    <time datetime="{{ $payment->payment_date->toIso8601String() }}">
                        {{ $paymentDate->format('M j, Y') }}
                        <span class="record-directory-meta">{{ $paymentDate->format('g:i A') }}</span>
                    </time>
                </x-record-cell>
                <x-record-cell label="Amount"><strong class="record-money">&#8369;{{ number_format((float) $payment->amount, 2) }}</strong></x-record-cell>
                <x-record-cell label="Method">{{ $payment->payment_method }}</x-record-cell>
                <x-record-cell label="Reference">{{ filled($payment->reference_number) ? $payment->reference_number : 'N/A' }}</x-record-cell>
                <x-record-cell class="record-directory-row-actions">
                    <div>
                        <a href="{{ route('member.payments.show', $payment) }}">Details</a>
                        <a href="{{ route('member.payments.receipt', $payment) }}">Receipt</a>
                    </div>
                </x-record-cell>
            </tr>
        @endforeach
    </x-record-table>
</x-record-page>
@endsection
