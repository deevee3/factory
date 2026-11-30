@extends('layouts.app')

@section('title', 'Orders for '.$artifact->title)

@section('content')
    <div class="card">
        <h2>Orders for {{ $artifact->title }}</h2>
        <p class="muted">Paid orders unlock the provenance packet for the buyer. This list is the record of what the artifact sold for.</p>
    </div>

    @if ($orders->isEmpty())
        <div class="card"><p class="muted">No orders yet.</p></div>
    @else
        <div class="card">
            <table>
                <thead><tr><th>Buyer</th><th>Amount</th><th>Stripe status</th><th>Date</th></tr></thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td>{{ $order->buyer?->name ?? 'account removed' }}</td>
                            <td>{{ $order->amountDollars() }}</td>
                            <td>{{ $order->status }}</td>
                            <td>{{ $order->created_at->toDateString() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
