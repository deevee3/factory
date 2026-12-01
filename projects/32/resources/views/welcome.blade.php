@extends('layouts.app')

@section('title', 'Trigger-based cold outreach')

@section('content')
    <h1>{{ config('theme.name') }}</h1>
    <p class="muted">{{ config('theme.tagline') }}</p>

    <div class="card">
        <h2>One trigger, one teardown, sent before the SDR wakes up</h2>
        <p>Mass blasts of "Hope this finds you well" are dead. {{ config('theme.name') }} watches a
            specific trigger you define — a broken checkout page, a missing mobile CTA, a dead link —
            fetches the target URL, stores the evidence, and turns it into a teardown and a short
            message you can send.</p>
        <div class="row">
            <a class="button" href="{{ route('login') }}">Sign in with Albert Pass</a>
            <a class="button secondary" href="{{ route('billing') }}">See plans</a>
        </div>
    </div>

    <div class="card">
        <h2>The rules that fire</h2>
        @if ($rules->isEmpty())
            <p class="empty">No rules yet — run <span class="mono">php artisan db:seed</span> to load the sample rules.</p>
        @else
            <table>
                <thead>
                    <tr><th>Trigger</th><th>Rule</th><th>Severity</th></tr>
                </thead>
                <tbody>
                    @foreach ($rules as $rule)
                        <tr>
                            <td>{{ $rule->trigger_type }}</td>
                            <td>{{ $rule->rule_text }}</td>
                            <td class="number">{{ $rule->severity }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if ($sampleTeardown)
        <div class="card">
            <h2>Sample teardown</h2>
            <p><strong>Issue:</strong> {{ $sampleTeardown->issue }}</p>
            <p><strong>Evidence:</strong> {{ $sampleTeardown->evidence }}</p>
            <p><strong>Why it matters:</strong> {{ $sampleTeardown->why_it_matters }}</p>
            <p><strong>Fix:</strong> {{ $sampleTeardown->fix }}</p>
            <p><strong>Estimated impact:</strong> {{ $sampleTeardown->estimated_impact }}</p>
            <div class="row">
                <button class="button secondary" data-copy-message="{{ $sampleTeardown->messages()->first()?->body }}">
                    Copy message
                </button>
            </div>
        </div>
    @endif

    <div class="card">
        <h2>Plans</h2>
        <table>
            <thead>
                <tr><th>Plan</th><th>Price</th><th>What it unlocks</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>Free</td>
                    <td class="number">$0/mo</td>
                    <td>One manual target, drafts, a manual check, sample data</td>
                </tr>
                <tr>
                    <td>Pilot</td>
                    <td class="number">$49/mo per seat</td>
                    <td>Unlimited targets, scheduled checks, teardown generation, SMTP send, CSV export</td>
                </tr>
            </tbody>
        </table>
        <p class="muted">Subscribe on the <a href="{{ route('billing') }}">billing page</a> after signing in.</p>
    </div>
@endsection
