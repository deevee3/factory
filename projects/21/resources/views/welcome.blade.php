@extends('layouts.app')

@section('content')
    <div class="card">
        <h2>Everything is generated now. This one was not.</h2>
        <p>Handmark lists objects a person made with their hands, in a specific situation, at a specific time. The score on each one comes from the proof the creator filed — uneven lines, time spent, one-of-one — not from a polish check.</p>
        <p class="label">How it works</p>
        <p class="muted">A creator files an artifact and its evidence. The app scores it against the rules stored in the database and prints a status badge. A collector buys it through Stripe and gets the provenance packet.</p>

        @if ($featured)
            <p class="label">Featured artifact</p>
            <p>
                <strong>{{ $featured->title }}</strong> — {{ $featured->priceDollars() }}
                by {{ $featured->creator?->name ?? 'unconfirmed creator' }}
            </p>
            <div class="row" style="margin-top: 16px;">
                <span class="score">{{ $featured->score()?->score ?? 0 }}</span>
                <span class="badge {{ $featured->score()?->badgeClass() ?? 'none' }}">{{ $featured->score()?->badge ?? 'Not enough proof' }}</span>
                <a class="button" href="{{ route('artifacts.show', $featured) }}">See the featured artifact</a>
                @auth
                    <a class="button secondary" href="{{ route('artifacts.create') }}">Submit an artifact</a>
                @else
                    <a class="button secondary" href="{{ route('artifacts.create') }}">Sign in, then submit</a>
                @endauth
            </div>
        @else
            <p class="muted">No artifacts listed yet.</p>
            @auth
                <div class="row" style="margin-top: 16px;">
                    <a class="button" href="{{ route('artifacts.create') }}">File the first one</a>
                </div>
            @else
                <div class="row" style="margin-top: 16px;">
                    <a class="button" href="{{ route('login') }}">Sign in to submit</a>
                </div>
            @endauth
        @endif
    </div>

    <div class="card">
        <h2>The rules the score uses</h2>
        <table>
            <thead>
                <tr><th>Signal</th><th>Rule</th><th>Score</th></tr>
            </thead>
            <tbody>
                @foreach ($rules as $rule)
                    <tr>
                        <td>{{ ucfirst(str_replace('_', ' ', $rule->signal_type)) }}</td>
                        <td>{{ $rule->rule_text }}</td>
                        <td>{{ $rule->score_delta > 0 ? '+' : '' }}{{ $rule->score_delta }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="muted">6 or higher: Human-made premium. 4 to 5: Human-made, needs more proof. 3 or lower: Not enough proof.</p>
    </div>

    <div class="card">
        <h2>Browse the marketplace</h2>
        <p>Public listings show the creator, the price, the score and the badge. Buying and submitting need a sign in through the shared Albert Pass WorkOS account.</p>
        <div class="row" style="margin-top: 12px;">
            <a class="button secondary" href="{{ route('marketplace') }}">Open the marketplace</a>
        </div>
    </div>
@endsection
