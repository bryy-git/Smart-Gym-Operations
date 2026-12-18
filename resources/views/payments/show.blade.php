@extends($routePrefix === 'staff.' ? 'layouts.staff' : 'layouts.admin')

@section('title', 'Payment Details')

@section('content')
<div class="page-heading">
    <h1>Payment #{{ $payment->payment_id }}</h1>
    <div class="button-row">
        <a class="button secondary" href="{{ route($routePrefix.'payments.receipt', $payment) }}">Printable Receipt</a>
    </div>
</div>
<section class="card">
    <dl>
        <dt>{{ $payment->membership ? 'Member' : 'Walk-in visitor' }}</dt><dd>@if ($payment->membership){{ $payment->membership->member->first_name }} {{ $payment->membership->member->last_name }} &#8212; {{ $payment->membership->member->user->email }}@else{{ $payment->walkIn->first_name }} {{ $payment->walkIn->last_name }} &#8212; {{ $payment->walkIn->address }}@endif</dd>
        <dt>{{ $payment->membership ? 'Membership' : 'Visit type' }}</dt><dd>{{ $payment->membership?->plan_name_snapshot ?? 'One-day walk-in pass' }}</dd>
        <dt>Amount</dt><dd>{{ number_format((float) $payment->amount, 2) }}</dd>
        <dt>Payment Method</dt><dd>{{ $payment->payment_method }}</dd>
        <dt>Reference Number</dt><dd>{{ filled($payment->reference_number) ? $payment->reference_number : 'N/A' }}</dd>
        <dt>Payment Date</dt><dd>{{ $payment->localPaymentDate()->format('M j, Y g:i A') }} PHT</dd>
        <dt>Received By</dt><dd>{{ $payment->receiver?->first_name }} {{ $payment->receiver?->last_name }}</dd>
        <dt>Notes</dt><dd>{{ filled($payment->notes) ? $payment->notes : 'N/A' }}</dd>
    </dl>
</section>
@endsection


