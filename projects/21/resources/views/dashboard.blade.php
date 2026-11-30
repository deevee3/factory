@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h2>{{ $user->name }}</h2>
        <p class="muted">{{ $user->email }} · {{ $user->role }} · member since {{ $user->created_at->toDateString() }}</p>
        <p>Plan: <strong>{{ $membership?->planLabel() ?? 'Free' }}</strong> ({{ $membership?->status ?? 'free' }})</p>
        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('artifacts.create') }}">Submit an artifact</a>
            <a class="button secondary" href="{{ route('marketplace') }}">Marketplace</a>
        </div>
    </div>

    <div class="card">
        <h2>Your recent submissions</h2>
        @if ($submissions->isEmpty())
            <p class="muted">Nothing filed yet. <a href="{{ route('artifacts.create') }}">Submit the first one</a>.</p>
        @else
            <table>
                <thead><tr><th>Artifact</th><th>Score</th><th>Badge</th></tr></thead>
                <tbody>
                    @foreach ($submissions as $artifact)
                        <tr>
                            <td><a href="{{ route('artifacts.show', $artifact) }}">{{ $artifact->title }}</a></td>
                            <td>{{ $artifact->score()?->score ?? 0 }}</td>
                            <td>{{ $artifact->score()?->badge ?? 'Not enough proof' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <p class="muted"><a href="{{ route('creator.dashboard') }}">Open the creator dashboard</a></p>
    </div>

    <div class="card">
        <h2>Your recent orders</h2>
        @if ($orders->isEmpty())
            <p class="muted">No purchases yet.</p>
        @else
            <table>
                <thead><tr><th>Artifact</th><th>Amount</th><th>Stripe status</th></tr></thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td><a href="{{ route('orders.show', $order) }}">{{ $order->artifact?->title ?? 'withdrawn artifact' }}</a></td>
                            <td>{{ $order->amountDollars() }}</td>
                            <td>{{ $order->status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>On the marketplace now</h2>
        @if ($featured->isEmpty())
            <p class="muted">No listings yet.</p>
        @else
            @foreach ($featured as $artifact)
                <p>
                    <a href="{{ route('artifacts.show', $artifact) }}">{{ $artifact->title }}</a>
                    — {{ $artifact->priceDollars() }}, score {{ $artifact->score()?->score ?? 0 }} ({{ $artifact->score()?->badge ?? 'Not enough proof' }})
                </p>
            @endforeach
        @endif
    </div>
@endsection
