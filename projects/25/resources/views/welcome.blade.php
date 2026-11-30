@extends('layouts.app')

@section('content')
    <div class="card">
        <h1>{{ config('theme.name') }}</h1>
        <p>{{ config('theme.tagline') }}</p>
        <p>
            Hearthline is a small home-base tool for housing organizations. A client records where they
            live and what feels unstable, chooses one anchor that would make life feel settled, and the
            app turns that anchor into one next action from a rule table the org keeps.
        </p>
        <p class="muted">Plain, practical, non-judgmental — like a caseworker helping someone make one small stable move.</p>
        <div class="row" style="margin-top: 16px;">
            <a class="button" href="{{ route('login') }}">Sign in with Albert Pass</a>
            <a class="button secondary" href="{{ route('help') }}">How the anchor method works</a>
            @auth
                <a class="button secondary" href="{{ route('billing') }}">Org license checkout</a>
            @endauth
        </div>
    </div>

    <div class="card">
        <h2>Sample anchor</h2>
        @if ($sample)
            <p>Your anchor: “{{ $sample->anchor_text }}”</p>
            <p>Next action: “{{ $sample->next_action }}”</p>
            <p>Completed: {{ $sample->completed ? 'yes' : 'no' }}</p>
            <p class="muted">This sample is shown until an organization has its own anchors.</p>
        @else
            <p class="muted">No sample anchor is loaded yet — run <code>php artisan migrate</code> to load the seed data.</p>
        @endif
    </div>

    <div class="card">
        <h2>Who pays</h2>
        <p>
            The client does not pay. The housing organization licensing Hearthline pays
            $1,000 once for an Org License: a branded home base for its clients, its own resources
            and referral path, staff CSV export, and the pilot report template.
        </p>
        <p class="muted">A Pilot Org is free for up to 20 clients, with no export and no branded report.</p>
    </div>

    <div class="card">
        <h2>The core loop</h2>
        <ol>
            <li>Capture the current housing reality.</li>
            <li>Choose one anchor: a routine, a place, a community connection, a storage system, a financial habit.</li>
            <li>Take the next action the rule table generates, and record it as completed.</li>
        </ol>
    </div>
@endsection
