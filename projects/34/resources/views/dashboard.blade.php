@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h1>Hello, {{ $user->display_name }}</h1>
        <p class="meta">
            <span>Plan: <span class="number">{{ $user->isPaid() ? 'Pilot' : 'Free' }}</span></span>
            <span>Saved items: {{ $savedItems->count() }}</span>
            <span>Feeling logs: {{ $logs->count() }}</span>
            @if ($trend !== null)
                <span>Feeling trend: <span class="number">{{ $trend }}/5</span></span>
            @endif
        </p>
        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('items.index') }}">Add item</a>
            <a class="button secondary" href="{{ route('plans.index') }}">Swap plan</a>
            <a class="button secondary" href="{{ route('tracker.index') }}">Log how you feel</a>
        </div>
    </div>

    <div class="card">
        <h2>Today's concern</h2>
        @if ($latestLookup)
            <p>
                <a href="{{ route('items.show', $latestLookup->item) }}">{{ $latestLookup->item->name }}</a>
                — score <span class="number">{{ $latestLookup->item->score }}</span>
                <span class="badge {{ $latestLookup->item->band() }}">{{ $latestLookup->item->concern_text }}</span>
            </p>
            <p class="muted">Safer swap: {{ $latestLookup->item->safer_swap }}</p>
        @elseif ($sampleItem)
            <p>
                Nothing saved yet. Start with
                <a href="{{ route('items.show', $sampleItem) }}">{{ $sampleItem->name }}</a>
                — score <span class="number">{{ $sampleItem->score }}</span>, swap: {{ $sampleItem->safer_swap }}.
            </p>
        @else
            <p class="muted">No items in the database yet.</p>
        @endif
    </div>

    <div class="card">
        <h2>Next swap</h2>
        @if ($nextSwap)
            <p>
                {{ $nextSwap->item->name }} → <span class="number">{{ $nextSwap->swap_text }}</span>
                <span class="badge {{ $nextSwap->status === 'completed' ? 'done' : 'watch' }}">{{ $nextSwap->status }}</span>
            </p>
            <div class="row" style="margin-top: 10px;">
                <a class="button" href="{{ route('plans.index') }}">Open the swap plan</a>
                <a class="button secondary" href="{{ route('tracker.index') }}">Log how it went</a>
            </div>
        @else
            <p class="muted">No swap chosen yet. Open an item and press “Try swap”.</p>
        @endif
    </div>

    <div class="card">
        <h2>Saved items</h2>
        @if ($savedItems->isEmpty())
            <p class="muted">Nothing saved yet. Look up a food or product and press Save.</p>
        @else
            <table>
                <thead>
                    <tr><th>Item</th><th>Flags</th><th>Score</th><th>Swap</th></tr>
                </thead>
                <tbody>
                    @foreach ($savedItems as $saved)
                        <tr>
                            <td><a href="{{ route('items.show', $saved->item) }}">{{ $saved->item->name }}</a></td>
                            <td>{{ implode(', ', $saved->item->flags()) }}</td>
                            <td class="number">{{ $saved->item->score }}</td>
                            <td>{{ $saved->item->safer_swap }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>This week's plans</h2>
        @if ($plans->isEmpty())
            <p class="muted">No weekly plan yet.</p>
        @else
            <table>
                <thead>
                    <tr><th>Week starting</th><th>Reminder</th><th>Steps done</th></tr>
                </thead>
                <tbody>
                    @foreach ($plans as $plan)
                        <tr>
                            <td>{{ $plan->week_start->toDateString() }}</td>
                            <td>{{ ucfirst($plan->reminder_day) }}</td>
                            <td class="number">{{ $plan->steps->where('status', 'done')->count() }} / {{ $plan->steps->count() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
