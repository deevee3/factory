@extends('layouts.app')

@section('title', 'Help and disclaimer')

@section('content')
    <div class="card">
        <h1>How the scoring works</h1>
        <p>
            Clear Plate reads the food, product, or habit you type and checks it
            against the rules stored in the database. Each flag adds one point:
        </p>
        <table>
            <thead>
                <tr><th>Flag</th><th>Score</th><th>What it means</th></tr>
            </thead>
            <tbody>
                @foreach ($rules as $rule)
                    <tr>
                        <td>{{ $rule->flag_name }}</td>
                        <td class="number">+{{ $rule->score_value }}</td>
                        <td>{{ $rule->description }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p>
            {{ $keywordCount }} keyword rules map everyday words to those flags.
            Scores land in three bands: 0–1 low concern, 2–3 watch, 4+ swap now.
        </p>
    </div>

    <div class="card">
        <h2>Disclaimer</h2>
        <p>
            Clear Plate is not medical advice and makes no diagnosis. A flag means
            a common concern, not a danger. It does not test your food, your body,
            or your environment, and it does not recommend supplements. If you have
            a health condition, talk to a clinician — this tool only helps you pick
            one practical swap.
        </p>
    </div>

    <div class="card">
        <h2>Support</h2>
        <p>
            Questions, corrections, or a swap worth adding:
            <a href="mailto:{{ config('theme.support_email') }}">{{ config('theme.support_email') }}</a>.
        </p>
        <p class="muted">No affiliate links, no fear-based copy, no long articles — just the flags and the swap.</p>
    </div>
@endsection
