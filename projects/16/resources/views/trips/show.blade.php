@extends('layouts.app')

@section('title', 'Trip detail')

@section('content')
    <div class="card">
        <h1>{{ $trip->location }} — {{ $trip->trip_date->format('Y-m-d') }}</h1>
        <p class="muted">
            {{ $trip->weatherLabel() }} · {{ $trip->catch_count }} lobsters ·
            gear: {{ $trip->gearIssueLabel() }} ·
            {{ $trip->market_price ? '$'.number_format((float) $trip->market_price, 2).'/lb' : 'no market price recorded' }} ·
            outcome: {{ $trip->outcome ?: 'not recorded' }}
        </p>
        <p>{{ $trip->notes }}</p>

        <div class="row">
            <a class="button secondary" href="{{ route('trips.edit', $trip->id) }}">Edit trip</a>
            <form class="inline" method="POST" action="{{ route('trips.delete', $trip->id) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="button danger" onclick="return confirm('Delete this trip?')">Delete</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h2>Recommendations from this trip</h2>
        @forelse ($recommendations as $recommendation)
            <p>
                <span class="badge risk">{{ $recommendation->risk_warning }}</span>
                {{ $recommendation->recommendation_text }}
                <span class="number">${{ $recommendation->estimated_savings }}</span>
                <span class="muted">rule #{{ $recommendation->rule_id }}</span>
            </p>
        @empty
            <p class="muted">No rule matched this trip. Check the weather, catch and market price.</p>
        @endforelse
    </div>

    <div class="card">
        <h2>Mark the outcome</h2>
        <form method="POST" action="{{ route('trips.outcome', $trip->id) }}">
            @csrf
            <label for="outcome">What happened</label>
            <select id="outcome" name="outcome" required>
                <option value="saved">Saved — the call worked</option>
                <option value="wasted">Wasted trip</option>
                <option value="partial">Partial</option>
                <option value="followed_recommendation">Followed the recommendation</option>
            </select>
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Record outcome</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Add a gear issue</h2>
        <form method="POST" action="{{ route('gear_issues.store') }}">
            @csrf
            <input type="hidden" name="trip_id" value="{{ $trip->id }}">
            <label for="issue_type">Issue</label>
            <select id="issue_type" name="issue_type" required>
                @foreach ($gearOptions as $value => $label)
                    @if ($value !== '')
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endif
                @endforeach
            </select>
            <label for="severity">Severity</label>
            <select id="severity" name="severity">
                <option value="low">Low</option>
                <option value="medium" selected>Medium</option>
                <option value="high">High</option>
            </select>
            <label for="issue_notes">Notes</label>
            <input type="text" id="issue_notes" name="notes" value="">
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Add gear issue</button>
            </div>
        </form>

        @if ($gearIssues->isNotEmpty())
            <table>
                <thead><tr><th>Issue</th><th>Severity</th><th>Status</th><th>Notes</th></tr></thead>
                <tbody>
                    @foreach ($gearIssues as $issue)
                        <tr>
                            <td>{{ $issue->issue_type }}</td>
                            <td>{{ $issue->severity }}</td>
                            <td>{{ $issue->isOpen() ? 'open' : 'fixed '.$issue->fixed_at->format('Y-m-d') }}</td>
                            <td>{{ $issue->notes }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Market prices recorded</h2>
        @forelse ($prices as $price)
            <p>${{ number_format((float) $price->price_per_lb, 2) }}/lb — {{ $price->source_note ?: 'dock price' }} ({{ $price->recorded_at?->format('Y-m-d H:i') }})</p>
        @empty
            <p class="muted">No market price recorded for this trip. <a href="{{ route('market_prices.index') }}">Add one</a>.</p>
        @endforelse
    </div>
@endsection
