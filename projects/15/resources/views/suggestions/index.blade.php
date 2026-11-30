@extends('layouts.app')

@section('title', 'Suggestions')

@section('content')
    <div class="card">
        <h1>Suggestions</h1>
        <p class="muted">Sorted by score. Each suggestion shows which rule fired, the signal, and the suggested action.</p>
        <div class="row">
            <span class="badge open">{{ $open }} open</span>
            <span class="badge accepted">{{ $accepted }} accepted</span>
            <span class="badge ignored">{{ $ignored }} ignored</span>
        </div>
    </div>

    @foreach ($suggestions as $suggestion)
        <div class="card suggestion">
            <p>
                <span class="number">{{ $suggestion->score }}</span>
                <strong>{{ $suggestion->title }}</strong>
                <span class="badge {{ $suggestion->status }}">{{ $suggestion->status }}</span>
            </p>
            <p>{{ $suggestion->body }}</p>
            <p class="muted mono">
                signal {{ $suggestion->signal }} · rule {{ $suggestion->rule?->name ?? 'manual' }} ·
                created {{ $suggestion->created_at->format('M j, H:i') }}
            </p>
            <div class="row" style="margin-top: 10px;">
                <form class="inline" method="POST" action="{{ route('suggestions.accept', $suggestion) }}">
                    @csrf
                    <button type="submit" class="button">Accept</button>
                </form>
                <a class="button secondary" href="{{ route('suggestions.show', $suggestion) }}">Edit</a>
                <form class="inline" method="POST" action="{{ route('suggestions.ignore', $suggestion) }}">
                    @csrf
                    <button type="submit" class="button secondary">Ignore</button>
                </form>
                <form class="inline" method="POST" action="{{ route('suggestions.snooze', $suggestion) }}">
                    @csrf
                    <input type="number" name="hours" value="4" min="1" max="168" style="max-width: 70px;">
                    <button type="submit" class="button secondary">Snooze h</button>
                </form>
            </div>
        </div>
    @endforeach

    @if ($suggestions->count() === 0)
        <div class="card">
            <p class="muted">No suggestions yet. Import rows, then run the rules from the dashboard.</p>
        </div>
    @endif
@endsection
