@extends('layouts.app')

@section('title', 'Paid human review')

@section('content')
    <div class="card">
        <h1>{{ config('theme.name') }}</h1>
        <p>{{ config('theme.tagline') }}</p>
        <p>An assistant can write the contract or read the scan. It cannot look you in the eye when the work goes wrong. Here a named person reviews the deliverable, signs off with a liability statement, and answers when something breaks.</p>
        <div class="row" style="margin-top: 16px;">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Start a review</a>
            @else
                <a class="button" href="{{ route('login') }}">Start review — sign in</a>
            @endauth
            <a class="button secondary" href="{{ route('billing') }}">Pricing</a>
            <a class="button secondary" href="{{ route('rules') }}">View rules</a>
        </div>
    </div>

    <div class="card">
        <h2>How it works</h2>
        <ol>
            <li>You submit a deliverable draft — a vendor contract, a scan summary, a plan.</li>
            <li>Stripe payment unlocks a human review (Standard $150, Premium $500 per deliverable).</li>
            <li>A named reviewer signs off with a liability statement and answers incidents on that deliverable.</li>
        </ol>
    </div>

    <div class="card">
        <h2>Plans</h2>
        <table>
            <thead>
                <tr><th>Plan</th><th>Price</th><th>What it unlocks</th></tr>
            </thead>
            <tbody>
                <tr><td>Free</td><td>$0</td><td>Account, deliverable intake, rules, incident reporting — no human sign-off</td></tr>
                @foreach ($plans as $plan => $details)
                    <tr>
                        <td>{{ $details['label'] }}</td>
                        <td>${{ number_format($details['amount'] / 100, 0) }} per deliverable</td>
                        <td>{{ $plan === 'premium' ? 'Priority sign-off, detailed notes, incident response' : 'Human review, sign-off, incident response' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card seal">
        <h2>A named person on the hook</h2>
        @if ($sampleDeliverable)
            <p><strong>{{ $sampleDeliverable->title }}</strong> — {{ $sampleDeliverable->deliverable_type }}</p>
            <p class="meta">
                <span class="badge paid">{{ $sampleDeliverable->paid_status }}</span>
                <span class="badge signed_off">{{ $sampleDeliverable->status }}</span>
                <span>Reviewed by {{ $sampleDeliverable->reviewer?->name ?? $sampleHumanName }}, {{ $sampleDeliverable->reviewer?->role ?? 'Operations Reviewer' }}</span>
            </p>
            <div class="quote">
                “{{ $sampleDeliverable->signOff()?->liability_statement }}” — {{ $sampleDeliverable->reviewer?->name ?? $sampleHumanName }},
                signed {{ $sampleDeliverable->signOff()?->signed_at?->toDateString() }}
            </div>
            <p class="muted">If this deliverable goes wrong, {{ $sampleDeliverable->reviewer?->name ?? $sampleHumanName }} is the person who answers. Sample response: “{{ $sampleIncidentResponse }}”</p>
        @else
            <p class="muted">No signed-off deliverables yet. Run <code>php artisan migrate</code> to load the day-one sample data.</p>
        @endif
    </div>

    <div class="card">
        <h2>Rules the intake uses</h2>
        <p class="muted">Deliverable type comes from the keyword table; the liability statement comes from the risk level. Both live in the database, not in the page.</p>
        <table>
            <thead><tr><th>Keyword</th><th>Deliverable type</th></tr></thead>
            <tbody>
                @foreach ($typeRules as $rule)
                    <tr><td>{{ $rule->keyword }}</td><td>{{ $rule->deliverable_type }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <table>
            <thead><tr><th>Risk level</th><th>Human panel</th><th>Liability statement</th><th>On incident</th></tr></thead>
            <tbody>
                @foreach ($liabilityRules as $rule)
                    <tr>
                        <td>{{ $rule->keyword }}</td>
                        <td>{{ $rule->keyword === 'human accountable' ? 'Named reviewer, Accountable' : ($rule->keyword === 'human review' ? 'Named reviewer, Reviewed' : 'No human sign-off') }}</td>
                        <td>{{ $rule->liability_statement }}</td>
                        <td>{{ $rule->incident_behavior }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
