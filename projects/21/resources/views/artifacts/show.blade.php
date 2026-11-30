@extends('layouts.app')

@section('title', $artifact->title)

@section('content')
    <div class="card">
        <h2>{{ $artifact->title }}</h2>
        <p class="label">Filed {{ $artifact->created_at->toDateString() }} · status {{ $artifact->status }}</p>
        <p>{{ $artifact->description }}</p>
        <div class="row" style="margin-top: 10px;">
            <span class="score">{{ $score?->score ?? 0 }}</span>
            <span class="badge {{ $score?->badgeClass() ?? 'none' }}">{{ $score?->badge ?? 'Not enough proof' }}</span>
            <span class="muted">{{ $artifact->priceDollars() }}</span>
        </div>
    </div>

    <div class="card">
        <h2>Who made it, and why</h2>
        <p><strong>{{ $artifact->creator?->name ?? 'unconfirmed creator' }}</strong>
            @if ($artifact->creator && ! $artifact->creator->confirmed)
                <span class="muted">(pending confirmation)</span>
            @endif
        </p>
        <p>{{ $artifact->creator?->situation ?? 'No situation recorded.' }}</p>
    </div>

    <div class="card">
        <h2>Provenance packet</h2>
        @if ($canSeePacket)
            <table>
                <thead><tr><th>Signal</th><th>Evidence</th></tr></thead>
                <tbody>
                    @foreach ($signals as $signal)
                        <tr>
                            <td>{{ ucfirst(str_replace('_', ' ', $signal->signal_type)) }}</td>
                            <td>{{ $signal->evidence_text }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($signals->isEmpty())
                <p class="muted">No evidence filed for this artifact yet.</p>
            @endif
        @else
            <p class="muted">The full packet — the imperfections, the time spent, the drafts — is for Pro Collector members. The score above is computed from the same evidence.</p>
            <div class="row" style="margin-top: 12px;">
                <a class="button secondary" href="{{ route('billing') }}">See the Pro Collector plan</a>
            </div>
        @endif
    </div>

    <div class="card">
        <h2>Buy it</h2>
        @if ($artifact->status === 'sold')
            <p class="muted">Already sold. The listing stays open in case another piece appears.</p>
        @endif

        @auth
            @if ($billingConfigured)
                <form method="POST" action="{{ route('artifacts.buy', $artifact) }}">
                    @csrf
                    <button type="submit" class="button">Buy for {{ $artifact->priceDollars() }} with Stripe</button>
                </form>
            @else
                <p class="muted">Stripe is not configured for this app yet, so checkout is off. Set STRIPE_KEY, STRIPE_SECRET and STRIPE_WEBHOOK_SECRET in <code>.env</code> and the buy button appears.</p>
            @endif
        @else
            <div class="row">
                <a class="button" href="{{ route('login') }}">Sign in to buy</a>
            </div>
        @endauth
    </div>

    @auth
        @if ($artifact->ownerUserId() === Auth::id())
            <div class="card">
                <h2>Manage this artifact</h2>
                <div class="row">
                    <a class="button secondary" href="{{ route('artifacts.edit', $artifact) }}">Edit</a>
                    <a class="button secondary" href="{{ route('creator.orders', $artifact) }}">View orders</a>
                    <form class="inline" method="POST" action="{{ route('artifacts.delete', $artifact) }}" onsubmit="return confirm('Remove this artifact? Its orders stay on the record.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="button danger">Delete</button>
                    </form>
                </div>
            </div>
        @endif
    @endauth
@endsection
