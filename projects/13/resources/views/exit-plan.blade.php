@extends('layouts.app')

@section('title', 'Exit plan')

@section('content')
    <div class="card">
        <h1>Exit plan</h1>
        <p>Status: <span class="badge {{ $plan->status }}">{{ $plan->status }}</span></p>
        <p class="muted">
            {{ $plan->isUnlocked()
                ? 'Unlocked — the full plan exports below.'
                : 'Draft. The score and the pattern list stay free; the full plan unlocks for $99.' }}
        </p>

        <div class="row" style="margin-top: 14px;">
            @if (! $plan->isUnlocked())
                <form method="POST" action="{{ route('exit-plan.unlock', $plan) }}">
                    @csrf
                    <button type="submit" class="button">Unlock full plan — $99</button>
                </form>
            @else
                <a class="button success" href="{{ route('exit-plan.export', $plan) }}">Export plan</a>
            @endif
            <a class="button secondary" href="{{ route('artifacts') }}">Build the artifact</a>
        </div>
    </div>

    <div class="card">
        <h2>What to replace</h2>
        <table>
            <thead>
                <tr><th>Stop doing</th><th>Ship instead</th><th>Skill</th><th>Role to target</th></tr>
            </thead>
            <tbody>
                @foreach ($plan->audit->topPatterns() as $pattern)
                    <tr>
                        <td class="mono">{{ $pattern }}</td>
                        <td>{{ $plan->deliverable ?: 'pick the deliverable that fits' }}</td>
                        <td>{{ $plan->skill ?: '—' }}</td>
                        <td>{{ $plan->role ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Next actions</h2>
        <ul>
            @foreach ($plan->nextActions() as $action)
                <li>{{ $action }}</li>
            @endforeach
        </ul>
    </div>

    <div class="card">
        <h2>{{ $plan->isUnlocked() ? 'Full plan' : 'Plan preview' }}</h2>
        @if ($plan->isUnlocked())
            <div class="summary">{{ $plan->summary }}</div>
        @else
            <p class="muted">
                Unlocking adds the week-by-week next actions and the export. Unlock starts Stripe Checkout for
                $99; the plan opens as soon as Stripe confirms the payment.
            </p>
        @endif
    </div>
@endsection
