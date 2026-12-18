<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F2F4F8">
    <title>Payment Receipt #{{ $payment->payment_id }} | SmartGym Operations</title>
    @include('layouts.partials.app-assets')
    <style data-turbo-track="dynamic">
        .receipt-page {
            --receipt-ink: #182235;
            --receipt-muted: #4c5a6e;
            --receipt-line: #d9e1eb;
            --receipt-accent: #263c61;
            background: #f2f4f8;
            color: var(--receipt-ink);
        }

        .receipt {
            width: min(100% - 2rem, 45rem);
            margin: 0 auto;
            padding-block: clamp(1.25rem, 5vw, 3.5rem);
        }

        .receipt-paper {
            padding: clamp(1.25rem, 5vw, 2.75rem);
            border: 1px solid var(--receipt-line);
            border-top: 3px solid var(--receipt-accent);
            border-radius: 1rem;
            background: #fff;
            box-shadow: 0 12px 36px rgb(27 44 69 / 8%);
        }

        .receipt-brand,
        .receipt-title,
        .receipt-actions {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .4rem 1rem;
        }

        .receipt-brand strong { font-size: .9rem; }
        .receipt-copy, .receipt-number { color: var(--receipt-muted); font-size: .85rem; }
        .receipt-title { margin: 1rem 0 1.25rem; }
        .receipt-title h1 {
            margin: 0;
            color: var(--receipt-ink);
            font-size: clamp(1.65rem, 5vw, 2.4rem);
            font-weight: 750;
        }

        .receipt-total {
            margin: 0;
            padding: .9rem 1.15rem;
            border: 1px solid var(--receipt-line);
            border-radius: .7rem;
            background: #edf1f7;
        }

        .receipt-total dt { color: var(--receipt-muted); font-size: .85rem; }
        .receipt-total dd {
            margin: .15rem 0 0;
            font-size: clamp(1.7rem, 6vw, 2.4rem);
            font-weight: 750;
            font-variant-numeric: tabular-nums;
            letter-spacing: -.035em;
            line-height: 1.15;
            overflow-wrap: anywhere;
        }

        .receipt-sections {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .receipt-sections h2 {
            margin: 0;
            padding-bottom: .6rem;
            border-bottom: 1px solid var(--receipt-line);
            color: var(--receipt-ink);
            font-size: .95rem;
            font-weight: 700;
        }

        .receipt-details {
            display: grid;
            gap: .75rem;
            margin: .75rem 0 0;
        }

        .receipt-details dt { color: var(--receipt-muted); font-size: .8rem; font-weight: 600; }
        .receipt-details dd { margin: .08rem 0 0; font-size: .925rem; overflow-wrap: anywhere; }

        .receipt-actions { align-items: center; margin-top: .85rem; }
        .receipt-back,
        .receipt-print {
            display: inline-flex;
            min-height: 2.75rem;
            align-items: center;
            justify-content: center;
            gap: .45rem;
            border-radius: .55rem;
            font-size: .875rem;
            font-weight: 650;
        }

        .receipt-back { color: var(--receipt-accent); text-decoration: none; }
        .receipt-back:hover { color: var(--receipt-ink); text-decoration: underline; }
        .receipt-print { padding: .5rem .9rem; border: 1px solid var(--receipt-accent); background: var(--receipt-accent); color: #fff; }
        .receipt-print:hover { border-color: var(--receipt-ink); background: var(--receipt-ink); }
        .receipt-actions :focus-visible { outline: 2px solid var(--receipt-accent); outline-offset: 3px; }

        @media screen and (max-width: 480px) {
            .receipt-sections { grid-template-columns: 1fr; gap: 1rem; }
        }

        @page { margin: 16mm; }

        @media print {
            .receipt-page { --receipt-ink: #111; --receipt-muted: #333; --receipt-line: #aaa; --receipt-accent: #111; min-height: 0; background: #fff; }
            .receipt { width: 100%; max-width: none; margin: 0; padding: 0; }
            .receipt-paper { padding: 0; border: 0; border-radius: 0; box-shadow: none; }
            .receipt-total { background: #fff; }
            .receipt-title, .receipt-total, .receipt-details > div { break-inside: avoid; }
            .receipt-sections h2 { break-after: avoid; }
            .receipt-actions { display: none; }
        }
    </style>
</head>
<body class="receipt-page">
    <main class="receipt">
        <article class="receipt-paper" aria-labelledby="receipt-title">
            <header>
                <div class="receipt-brand">
                    <strong>SmartGym Operations</strong>
                    <span class="receipt-copy">{{ $audience }} copy</span>
                </div>
                <div class="receipt-title">
                    <h1 id="receipt-title">Payment Receipt</h1>
                    <span class="receipt-number">Receipt #{{ $payment->payment_id }}</span>
                </div>
            </header>

            <dl class="receipt-total">
                <dt>Amount paid</dt>
                <dd>&#8369;{{ number_format((float) $payment->amount, 2) }}</dd>
            </dl>

            <div class="receipt-sections">
                <section aria-labelledby="receipt-member-title">
                    <h2 id="receipt-member-title">{{ $payment->membership ? 'Member details' : 'Walk-in visitor details' }}</h2>
                    <dl class="receipt-details">
                        <div>
                            <dt>{{ $payment->membership ? 'Member' : 'Visitor' }}</dt>
                            <dd>@if ($payment->membership){{ $payment->membership->member->first_name }} {{ $payment->membership->member->last_name }}@else{{ $payment->walkIn->first_name }} {{ $payment->walkIn->last_name }}@endif</dd>
                        </div>
                        <div>
                            <dt>{{ $payment->membership ? 'Email' : 'Address' }}</dt>
                            <dd>{{ $payment->membership ? $payment->membership->member->user->email : $payment->walkIn->address }}</dd>
                        </div>
                        <div>
                            <dt>{{ $payment->membership ? 'Membership Plan' : 'Visit type' }}</dt>
                            <dd>{{ $payment->membership?->plan_name_snapshot ?? 'One-day walk-in pass' }}</dd>
                        </div>
                    </dl>
                </section>

                <section aria-labelledby="receipt-payment-title">
                    <h2 id="receipt-payment-title">Payment details</h2>
                    <dl class="receipt-details">
                        <div>
                            <dt>Payment Method</dt>
                            <dd>{{ $payment->payment_method }}</dd>
                        </div>
                        <div>
                            <dt>Payment Date</dt>
                            <dd><time datetime="{{ $payment->payment_date->toIso8601String() }}">{{ $payment->localPaymentDate()->format('M j, Y g:i A') }} PHT</time></dd>
                        </div>
                        <div>
                            <dt>Reference Number</dt><dd>{{ filled($payment->reference_number) ? $payment->reference_number : 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt>Received By</dt>
                            <dd>{{ $payment->receiver?->first_name }} {{ $payment->receiver?->last_name }}</dd>
                        </div>
                    </dl>
                </section>
            </div>
        </article>

        <div class="receipt-actions">
            <a class="receipt-back" href="{{ route(strtolower($audience).'.payments.index') }}">
                <span aria-hidden="true">&larr;</span>
                {{ $audience === 'Member' ? 'Back to payment history' : 'Back to payments' }}
            </a>
            <button class="receipt-print" type="button" onclick="window.print()">Print Receipt</button>
        </div>
    </main>
</body>
</html>
