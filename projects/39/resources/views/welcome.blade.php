@extends('layouts.app')

@section('content')
    <div class="card">
        <h2>{{ config('theme.name') }}</h2>
        <p>{{ config('theme.tagline') }}</p>
        <p>
            You own the movie, the book, the article, the podcast. You start it,
            drift, check your phone, and feel bad about it. Still Here runs one
            focus session at a time: pick a target, run the timer, log every
            distraction, and end with a saved reflection and a next action.
        </p>
        <p class="muted">No blocking, no AI coaching, no feed. Just notice, log, continue.</p>
        <div class="row" style="margin-top: 16px;">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Start a session</a>
            @else
                <a class="button" href="{{ route('login') }}">Sign in</a>
            @endauth
        </div>
    </div>

    <div class="card">
        <h2>How one session works</h2>
        <ol>
            <li>Pick the content type and the length. Leave the length blank and the seeded default for that type is used.</li>
            <li>The timer runs and the progress bar shows elapsed / target.</li>
            <li>Every time you drift, tap the button. Each tap counts as one distraction.</li>
            <li>End the session: elapsed time, distraction count and the reflection are saved to the database.</li>
        </ol>
        <p class="muted">Sessions can only be created and saved after signing in through Albert Pass.</p>
    </div>

    <div class="card">
        <h2>Sample session preview</h2>
        <table>
            <thead>
                <tr>
                    <th>Content type</th>
                    <th>Default length</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($contentTypes as $type)
                    <tr>
                        <td>{{ $type->name }}</td>
                        <td>{{ $type->default_duration_minutes }} min</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>What the end screen says</h2>
        <table>
            <thead>
                <tr>
                    <th>Distractions logged</th>
                    <th>Reflection</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rules as $rule)
                    <tr>
                        <td>
                            @if ($rule->max_distractions >= 1000000)
                                {{ $rule->min_distractions }}+
                            @else
                                {{ $rule->min_distractions }}–{{ $rule->max_distractions }}
                            @endif
                        </td>
                        <td>{{ $rule->message }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Finish-a-book pack — $19 one-time</h2>
        <p>Seven day-by-day templates (25-minute chapters, a 15-minute article, a 45-minute podcast, a review day), pack sessions started straight from the template, and a CSV export of your history.</p>
        <p class="muted">Free account: focus sessions, history and settings. The pack unlocks when Stripe confirms the payment.</p>
        @auth
            <div class="row" style="margin-top: 12px;">
                <a class="button ember" href="{{ route('billing') }}">Buy the pack</a>
                <a class="button secondary" href="{{ route('pack') }}">See the pack</a>
            </div>
        @else
            <p class="muted">Sign in to buy the pack.</p>
        @endauth
    </div>
@endsection
