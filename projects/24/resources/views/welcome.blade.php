@extends('layouts.app')

@section('content')
    <div class="card">
        <h2>{{ config('theme.name') }}</h2>
        <p>{{ config('theme.tagline') }}</p>
        <p>
            Algorithms feed you more of what you clicked yesterday. Stumble Deck
            draws five cards from a seeded deck of {{ $deckSize }} cards using
            written rules: categories you saved or marked "not for me" weigh
            less, and no category repeats more than twice in a row. You get a
            concrete thing to try, not another feed.
        </p>

        <form method="GET" action="{{ route('draw') }}" style="margin-top: 14px;">
            <label for="prompt">A broad interest, a mood, or a vague question</label>
            <input type="text" id="prompt" name="prompt" placeholder="e.g. stuck on a new offer for clients"
                   value="{{ old('prompt', request('prompt', '')) }}">
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Surprise me</button>
                @guest
                    <a class="button secondary" href="{{ route('login') }}">Sign in</a>
                @endguest
            </div>
            <p class="muted">
                @guest
                    "Surprise me" takes you to sign-in first, and your prompt comes with you.
                @endguest
            </p>
        </form>
    </div>

    <div class="card">
        <h2>Plans</h2>
        <div class="plans">
            <div>
                <p><strong>Free</strong> — $0</p>
                <p class="muted">The full seeded deck of {{ $deckSize }} cards: draw, react, save, and review your history.</p>
            </div>
            <div>
                <p><strong>Pilot</strong> — $5/mo</p>
                <p class="muted">Weekly card sets in the draw, plus CSV or JSON exports of your saved cards and each weekly set.</p>
            </div>
        </div>
        <p class="muted">Payment runs through Stripe. Sign-in runs through Albert Pass (WorkOS).</p>
    </div>
@endsection
