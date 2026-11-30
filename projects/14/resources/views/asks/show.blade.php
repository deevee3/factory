@extends('layouts.app')

@section('title', 'Request detail')

@section('content')
    <div class="card">
        <h2>{{ $ask->occasion }} in {{ $ask->city }}</h2>
        <p>
            Status: <span class="badge {{ $ask->status }}">{{ $ask->status }}</span>
            @if ($ask->answered_at)
                <span class="muted">answered {{ $ask->answered_at->toDateString() }}</span>
            @endif
        </p>
        <table>
            <tbody>
                <tr><th>City</th><td>{{ $ask->city }}</td></tr>
                <tr><th>Occasion</th><td>{{ $ask->occasion }}</td></tr>
                <tr><th>Budget band</th><td>{{ $ask->budget_band }}</td></tr>
                <tr><th>Vibe</th><td>{{ $ask->vibe }}</td></tr>
                <tr><th>Dietary need</th><td>{{ $ask->dietary_need }}</td></tr>
                <tr><th>Time available</th><td>{{ $ask->time_available }}</td></tr>
            </tbody>
        </table>

        @if ($ask->pick)
            <div class="pick" style="margin-top: 14px;">
                <strong>{{ $ask->pick->pick_name }}</strong>
                <p>{{ $ask->pick->reason }}</p>
                <a class="button" href="{{ route('asks.recommendation', $ask) }}">Open the recommendation</a>
            </div>
        @elseif ($suggestion)
            <p class="muted">The rules table points at <strong>{{ $suggestion->pick_name }}</strong>; D'Vaughn confirms or replaces it.</p>
        @else
            <p class="muted">No match in the recommendation table yet — the curator will add one by hand.</p>
        @endif

        @if ($ask->notes->isNotEmpty())
            <div class="card" style="margin-top: 14px;">
                <h3>Curator notes</h3>
                @foreach ($ask->notes as $note)
                    <p class="muted">{{ $note->note }} <span class="muted">({{ $note->created_at->toDateString() }})</span></p>
                @endforeach
            </div>
        @endif
    </div>

    <div class="card">
        <h2>Rate this pick</h2>
        @if ($ask->ratings->isNotEmpty())
            @foreach ($ask->ratings as $rating)
                <p><span class="badge {{ $ask->isAnswered() ? 'active' : 'pending' }}">{{ $rating->rating }}</span> {{ $rating->comment }}</p>
            @endforeach
        @endif
        <form method="POST" action="{{ route('asks.rate', $ask) }}">
            @csrf
            <label for="rating">Did the pick work?</label>
            <select name="rating" id="rating">
                <option value="yes">Yes</option>
                <option value="no">No</option>
            </select>
            <label for="comment">Notes</label>
            <textarea name="comment" id="comment" rows="3" placeholder="Optional notes about the pick"></textarea>
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Save rating</button>
                <a class="button secondary" href="{{ route('history') }}">History</a>
            </div>
        </form>
    </div>
@endsection
