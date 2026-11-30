@extends('layouts.app')

@section('title', 'Hold on for you')

@section('content')
    <div class="card">
        <h1>{{ config('theme.name') }}</h1>
        <p>{{ config('theme.tagline') }}</p>
        <p>
            The gym cancellation, the medical bill dispute, the internet provider you have
            been meaning to haggle with — you know it needs a phone call, and you never have
            the time. A HoldKeeper agent calls the provider, waits on hold, records what
            happened, and sends you the outcome in writing with the receipt.
        </p>
        <div class="row" style="margin-top: 16px;">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Go to dashboard</a>
            @else
                <a class="button" href="{{ route('login') }}">Sign in</a>
            @endauth
            <a class="button secondary" href="{{ route('help') }}">How it works</a>
        </div>
    </div>

    <div class="card">
        <h2>Pricing</h2>
        <table>
            <thead>
                <tr><th>Plan</th><th>Price</th><th>What you get</th></tr>
            </thead>
            <tbody>
                @foreach ($plans as $key => $plan)
                    <tr>
                        <td>{{ $plan['name'] }}</td>
                        <td class="mono">{{ $plan['price'] }}</td>
                        <td>{{ $plan['description'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="muted">You pay only for calls a human agent actually completed.</p>
    </div>

    <div class="card">
        <h2>Sample scenarios</h2>
        <p class="muted">These come from the scenario and rule tables in the database, not from
            text baked into the page. An admin can change them in the rule editor.</p>
        <table>
            <thead>
                <tr><th>Scenario</th><th>Keywords</th><th>Typical hold</th><th>Outcome</th><th>Needs from you</th></tr>
            </thead>
            <tbody>
                @foreach ($scenarios as $scenario)
                    <tr>
                        <td>{{ $scenario->name }}</td>
                        <td class="mono">{{ $scenario->keywords }}</td>
                        <td class="mono">{{ $scenario->hold_seconds }}s</td>
                        <td>{{ $scenario->outcome }}</td>
                        <td>{{ $scenario->needs_user ?? 'Nothing' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>What happens after you sign in</h2>
        <ul>
            <li>You create a task: who to call, what you want, and any constraints.</li>
            <li>You pay — $5 for one call, or $19 a month for up to three.</li>
            <li>An agent makes the call and writes the transcript line by line.</li>
            <li>If the agent needs something from you, the task flags it and tells you exactly what.</li>
            <li>You get the outcome, the receipt, and the next steps in your outcome inbox.</li>
        </ul>
    </div>
@endsection
