@extends('layouts.account')

@section('title', 'Payment Details')

@section('content')
<x-record-page class="member-record-directory" data-bs-theme="dark" title="Payment Details" :description="'Receipt #'.$payment->payment_id">
    <x-slot:actions>
        <a class="record-directory-button" href="{{ route('member.payments.index') }}">Back to payment history</a>
    </x-slot:actions>

    <section class="record-directory-panel record-directory-toolbar" aria-labelledby="member-payment-summary">
        <div class="record-directory-list-heading"><h2 id="member-payment-summary">Payment summary</h2></div>
        <dl class="record-directory-fields member-payment-summary">
            <div><dt>Membership</dt><dd>{{ $payment->membership->plan_name_snapshot }}</dd></div>
            <div><dt>Amount</dt><dd class="record-money">&#8369;{{ number_format((float) $payment->amount, 2) }}</dd></div>
            <div><dt>Payment Method</dt><dd>{{ $payment->payment_method }}</dd></div>
            <div><dt>Reference Number</dt><dd>{{ filled($payment->reference_number) ? $payment->reference_number : 'N/A' }}</dd></div>
            <div>
                <dt>Payment Date</dt>
                <dd><time datetime="{{ $payment->payment_date->toIso8601String() }}">{{ $payment->localPaymentDate()->format('M j, Y g:i A') }} PHT</time></dd>
            </div>
        </dl>
        <div class="record-directory-actions">
            <a class="record-directory-button record-directory-primary" href="{{ route('member.payments.receipt', $payment) }}">Printable Receipt</a>
            <a class="record-directory-button" href="{{ route('member.concerns.create', ['category' => 'Payment', 'payment_id' => $payment->payment_id]) }}">Report issue</a>
        </div>
    </section>
</x-record-page>
@endsection


