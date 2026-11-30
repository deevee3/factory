@extends('layouts.app')

@section('title', 'Payment history')

@section('content')
    <div class="card">
        <h2>Payment history</h2>
        <p class="muted">Every payment attempt for your deliverables. Failed ones can be retried from here.</p>

        @if ($payments->isEmpty())
            <p class="muted">No payments recorded.</p>
        @else
            <table>
                <thead>
                    <tr><th>Deliverable</th><th>Plan</th><th>Amount</th><th>Status</th><th>Stripe payment</th><th>Date</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($payments as $payment)
                        <tr>
                            <td>{{ $payment->deliverable?->title ?? '—' }}</td>
                            <td>{{ $payment->plan }}</td>
                            <td>{{ $payment->amountFormatted() }}</td>
                            <td><span class="badge {{ $payment->status }}">{{ $payment->status }}</span></td>
                            <td class="muted">{{ $payment->stripe_payment_id ?? '—' }}</td>
                            <td>{{ $payment->created_at->toDateString() }}</td>
                            <td>
                                @if ($payment->status === 'failed')
                                    <form class="inline" method="POST" action="{{ route('payments.retry', $payment) }}">
                                        @csrf
                                        <button type="submit" class="button">Retry</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if ($billingConfigured)
            <div class="row" style="margin-top: 16px;">
                <form method="POST" action="{{ route('billing.portal') }}">
                    @csrf
                    <button type="submit" class="button secondary">Stripe billing portal</button>
                </form>
            </div>
        @endif
    </div>
@endsection
