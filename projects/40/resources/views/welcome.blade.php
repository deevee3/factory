@extends('layouts.app')

@section('content')
    <div class="card">
        <h1>{{ config('theme.name') }}</h1>
        <p>{{ config('theme.tagline') }}</p>
        <p>
            Work, kids and money leave no room to notice a marriage slipping.
            {{ config('theme.name') }} is a two-minute daily check-in for both partners:
            each of you logs mood, stress, concern and need; the app reads the stored
            rules, suggests one small action, and writes a weekly summary you can copy
            and talk about.
        </p>
        <p class="muted">
            It is a check-in tool, not therapy. It does not diagnose and it does not
            replace professional care.
        </p>
        <div class="row" style="margin-top: 16px;">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Go to dashboard</a>
            @else
                <a class="button" href="{{ route('auth.start') }}">Sign in with Albert Pass</a>
            @endauth
        </div>
    </div>

    <div class="card">
        <h2>How the loop works</h2>
        <ol>
            <li>Each partner submits a daily check-in: mood 1-5, stress 1-5, concern, need.</li>
            <li>Stored rules look for the pattern — stress on three days in a row, both
                moods low, "never/always/ignored" in the conflict text.</li>
            <li>The app suggests one action with a due date. Complete it, add a reflection.</li>
            <li>The weekly summary keeps the scores. Pilot members get a monthly summary
                reviewed by a person.</li>
        </ol>
    </div>

    <div class="card summary">
        <h2>Price</h2>
        <p><strong>Free</strong> — daily check-ins, suggested actions, the weekly summary.</p>
        <p><strong>Pilot — $15/mo</strong> — guided weekly check-ins, the monthly summary,
            a reviewed monthly summary, and CSV export of everything the app stored.</p>
        <p class="muted">Pilot is a first test, priced to be cheaper than one hour of therapy.</p>
    </div>
@endsection
