@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h2>Welcome back, {{ $user->name }}</h2>
        <p class="muted">{{ $user->email }}</p>
        <div class="row" style="margin-top: 14px;">
            <span class="tag">Plan: {{ $settings->plan }}</span>
            <span class="tag">Subscription: {{ $settings->subscription_status }}</span>
            <span class="tag">Saved cards: {{ $savedCount }}</span>
            @if ($settings->last_draw_at)
                <span class="tag">Last draw: {{ $settings->last_draw_at->toDateString() }}</span>
            @endif
        </div>
    </div>

    <div class="card">
        <h2>Draw</h2>
        <form method="GET" action="{{ route('draw') }}">
            <label for="prompt">Interest, mood, or vague question</label>
            <input type="text" id="prompt" name="prompt" placeholder="e.g. new tools for a one-page offer"
                   value="{{ old('prompt', $prompt) }}">
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Surprise me</button>
                <a class="button secondary" href="{{ route('history') }}">Draw history</a>
                <a class="button secondary" href="{{ route('saved') }}">Saved cards</a>
            </div>
        </form>
        <p class="muted">
            The draw uses the stored rules: keyword boosts from your prompt, the
            scoring table, and your own reactions — saved and rejected categories
            weigh less, so the next draw goes sideways.
        </p>
    </div>

    <div class="card">
        <h2>Recent draws</h2>
        @if ($recentDraws->isEmpty())
            <p class="muted">No draws yet. Hit "Surprise me" to get five cards.</p>
        @else
            <ul>
                @foreach ($recentDraws as $draw)
                    <li>
                        <a href="{{ route('draws.show', $draw->id) }}">
                            {{ $draw->prompt !== '' ? $draw->prompt : 'Blank prompt' }}
                        </a>
                        — {{ $draw->created_at->toDateTimeString() }}
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card">
        <h2>Weekly card sets</h2>
        <p class="muted">
            @if ($settings->isPilot())
                Pilot plan: weekly card sets are added to your draws, and you can export them.
            @else
                Weekly card sets and exports are part of the Pilot plan ($5/mo).
            @endif
        </p>
        <div class="row">
            <a class="button secondary" href="{{ route('weekly') }}">Weekly sets</a>
            <a class="button secondary" href="{{ route('billing') }}">Billing</a>
        </div>
    </div>
@endsection
