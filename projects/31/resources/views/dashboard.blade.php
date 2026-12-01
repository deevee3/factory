@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h2>{{ $user->name }}</h2>
        <p class="muted">{{ $user->email }}</p>
        <div class="row" style="margin-top: 10px;">
            <span class="badge">{{ ucfirst($user->plan) }} plan</span>
            <span class="badge">weekly target {{ $user->weekly_target }}</span>
            <span class="badge">plan max {{ $limits->max_variations }} variations</span>
            <span class="badge">{{ $creativeCount }} imported creative(s)</span>
        </div>
    </div>

    <div class="card">
        <h2>Quick actions</h2>
        <div class="row">
            <a class="button" href="{{ route('briefs.create') }}">Brief builder</a>
            <a class="button secondary" href="{{ route('import') }}">Import ad data</a>
            <a class="button secondary" href="{{ route('packs.index') }}">Brief packs</a>
            <a class="button secondary" href="{{ route('weekly') }}">Weekly pipeline</a>
            <a class="button secondary" href="{{ route('case-studies') }}">Case study pack</a>
            <a class="button secondary" href="{{ route('rules') }}">Rule library</a>
            <a class="button secondary" href="{{ route('billing') }}">Billing</a>
            <a class="button secondary" href="{{ route('settings') }}">Settings</a>
        </div>
    </div>

    <div class="card">
        <h2>Recent brief packs</h2>
        @if ($packs->isEmpty())
            <p class="muted">No packs yet. Build one in the Brief builder or run the weekly pipeline.</p>
        @else
            <table>
                <thead>
                    <tr><th>Week</th><th>Target</th><th>Status</th><th>Briefs</th></tr>
                </thead>
                <tbody>
                    @foreach ($packs as $pack)
                        <tr>
                            <td><a href="{{ route('packs.show', $pack) }}">{{ $pack->week_start->toDateString() }}</a></td>
                            <td>{{ $pack->target_count }}</td>
                            <td>{{ $pack->status }}</td>
                            <td>{{ $pack->briefs->count() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Pilot and subscription</h2>
        @if ($pilot)
            <p>Pilot: <strong>{{ $pilot->brand_name }}</strong> — {{ $pilot->status }}, ${{ (int) $pilot->price }},
                signed {{ $pilot->signed_at?->toDateString() ?? 'not yet' }}.</p>
        @else
            <p>No pilot record yet. <a href="{{ route('pilot.start') }}">Start the proof-only pilot</a>.</p>
        @endif

        @if ($subscription)
            <p>Subscription: <strong>{{ $subscription->stripe_status }}</strong>
                @if ($subscription->canceled())
                    — access until {{ $subscription->ends_at?->toDateString() }}, then limits drop to free.
                @endif
            </p>
        @else
            <p class="muted">No Stripe subscription yet. Plans are on the Billing page.</p>
        @endif
    </div>
@endsection
