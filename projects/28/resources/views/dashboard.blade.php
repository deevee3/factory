@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1>{{ $user->name }}, this is your OwnPack account</h1>
    <p class="muted">Licenses you own, what is still open, and the files you can take home.</p>

    <div class="grid">
        <div class="card">
            <span class="label">Licenses</span>
            <h2>{{ $licenses->count() }}</h2>
            @foreach ($licenses as $license)
                <p>
                    <a href="{{ route('licenses.index') }}">{{ $license->product->name }}</a>
                    <span class="badge {{ $license->status }}">{{ $license->status }}</span>
                </p>
            @endforeach
        </div>

        <div class="card">
            <span class="label">Pilot status</span>
            <h2>{{ $pilotSignups->isEmpty() ? 'Not signed' : $pilotSignups->first()->status }}</h2>
            @foreach ($pilotSignups as $signup)
                <p>{{ $signup->buyer_name }} · {{ number_format($signup->amount_cents / 100, 2) }} · {{ $signup->created_at->format('Y-m-d') }}</p>
            @endforeach
            @if ($pilot && $pilotSignups->isEmpty())
                <div class="row" style="margin-top:10px">
                    <a class="button accent" href="{{ route('pilot') }}">{{ $pilotCtaLabel }}</a>
                </div>
            @endif
        </div>

        <div class="card">
            <span class="label">Downloads</span>
            <h2>{{ $licenses->sum(fn ($license) => $license->downloads->count()) }}</h2>
            <p class="muted">Tokenized installer links attached to your licenses.</p>
        </div>
    </div>

    <div class="card">
        <h2>Next actions</h2>
        <div class="row">
            @if ($starterPack)
                <a class="button accent" href="{{ route('product.show', $starterPack->slug) }}">{{ $ctaLabel }}</a>
            @endif
            <a class="button secondary" href="{{ route('billing.index') }}">Billing</a>
            <a class="button secondary" href="{{ route('catalog.index') }}">Catalog</a>
        </div>
    </div>

    @if ($orders->isEmpty())
        <div class="card">
            <p>No orders yet. A Stripe charge records an order here and issues a license.</p>
        </div>
    @else
        <div class="card">
            <h2>Recent orders</h2>
            <table>
                <tr><th>Product</th><th>Amount</th><th>Status</th><th>Date</th></tr>
                @foreach ($orders->take(5) as $order)
                    <tr>
                        <td>{{ $order->product->name }}</td>
                        <td>{{ number_format($order->amount_cents / 100, 2) }}</td>
                        <td><span class="badge {{ $order->status }}">{{ $order->status }}</span></td>
                        <td>{{ $order->created_at->format('Y-m-d') }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif
@endsection
