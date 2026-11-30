@extends('layouts.app')

@section('title', 'Invoices')

@section('content')
    <div class="card">
        <h2>Invoices</h2>
        @if ($invoices->isEmpty())
            <p class="muted">Nothing charged yet. Stripe invoices appear here once the webhook records them.</p>
        @else
            <table>
                <thead>
                    <tr><th>Stripe invoice</th><th>Amount</th><th>Status</th><th>Date</th></tr>
                </thead>
                <tbody>
                    @foreach ($invoices as $invoice)
                        <tr>
                            <td>{{ $invoice->stripe_invoice_id ?? 'pending Stripe invoice' }}</td>
                            <td>${{ number_format($invoice->amount / 100, 2) }}</td>
                            <td><span class="badge {{ $invoice->status }}">{{ $invoice->status }}</span></td>
                            <td>{{ $invoice->created_at->toDateString() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Access grants</h2>
        @if ($grants->isEmpty())
            <p class="muted">No grants yet. A paid ask or an active subscription creates one.</p>
        @else
            <table>
                <thead>
                    <tr><th>Grant</th><th>Amount</th><th>Status</th><th>Payment</th><th>Created</th></tr>
                </thead>
                <tbody>
                    @foreach ($grants as $grant)
                        <tr>
                            <td>{{ $grant->grant_type }}</td>
                            <td>${{ number_format($grant->amount / 100, 2) }}</td>
                            <td><span class="badge {{ $grant->status }}">{{ $grant->status }}</span></td>
                            <td>{{ $grant->stripe_payment_id ?? '—' }}</td>
                            <td>{{ $grant->created_at->toDateString() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <a class="button secondary" href="{{ route('billing') }}">Back to billing</a>
    </div>
@endsection
