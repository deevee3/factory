@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h2>Your status</h2>
        <p>
            Billing:
            <span class="badge {{ $subscription ? $subscription->status : 'free' }}">
                {{ $subscription ? $subscription->status : 'no plan yet' }}
            </span>
            @if ($canAsk)
                <span class="badge active">asks unlocked</span>
            @else
                <span class="badge draft">asks locked</span>
            @endif
        </p>
        <p class="muted">Taste profile: {{ $profile->city }} · {{ $profile->budget_preference }} · {{ $profile->dietary_need }}
            @if ($profile->tagList() !== [])
                · {{ implode(', ', $profile->tagList()) }}
            @endif
        </p>
        <div class="row" style="margin-top: 12px;">
            <a class="button accent" href="{{ route('asks.create') }}">Ask for a pick</a>
            @if (! $canAsk)
                <a class="button secondary" href="{{ route('billing') }}">Unlock asks</a>
            @endif
            <a class="button secondary" href="{{ route('history') }}">History</a>
        </div>
    </div>

    <div class="card">
        <h2>Recent asks</h2>
        @if ($asks->isEmpty())
            <p class="muted">No asks yet. The first one is a Cincinnati dinner.</p>
        @else
            <table>
                <thead>
                    <tr><th>Ask</th><th>City</th><th>Occasion</th><th>Status</th><th>Pick</th></tr>
                </thead>
                <tbody>
                    @foreach ($asks as $ask)
                        <tr>
                            <td><a href="{{ route('asks.show', $ask) }}">{{ $ask->occasion }} — {{ $ask->vibe }}</a></td>
                            <td>{{ $ask->city }}</td>
                            <td>{{ $ask->occasion }}</td>
                            <td><span class="badge {{ $ask->status }}">{{ $ask->status }}</span></td>
                            <td>{{ $ask->pick?->pick_name ?? 'waiting for D\'Vaughn' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if (! $canAsk)
        <div class="card">
            <h2>Sample picks (free tier)</h2>
            @foreach ($samples as $sample)
                <div class="pick">
                    <strong>{{ $sample->pick_name }}</strong>
                    <div class="muted">{{ $sample->city }} · {{ $sample->occasion }} · {{ $sample->budget_band }}</div>
                </div>
            @endforeach
            <p class="muted">A paid plan replaces samples with a human answer to your own ask.</p>
        </div>
    @endif

    <div class="card">
        <h2>Taste tags available</h2>
        <div class="tag-list">
            @foreach ($tags as $tag)
                <span class="badge">{{ $tag->name }}</span>
            @endforeach
        </div>
        <p class="muted">Set these in Settings; they are saved to your profile, not learned from your ratings.</p>
    </div>
@endsection
