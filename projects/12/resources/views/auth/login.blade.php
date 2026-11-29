@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h1>Sign in to {{ config('theme.name') }}</h1>
        <p class="muted">Sign-in is WorkOS AuthKit through the shared Albert Pass application — one WorkOS
            application for every factory app, so there is no SpendGate password to remember.</p>
        <div class="row" style="margin-top: 14px;">
            <a class="button" href="{{ route('auth.start') }}">Sign in with Albert Pass</a>
            <a class="button accent" href="{{ route('auth.start') }}">Create team</a>
        </div>
        <p class="muted">Signing in creates your team and seeds it with the default rules, keywords,
            merchant categories, and the card <code class="mono">AGENT-001</code> ($500 budget, $200 daily
            limit, $100 max amount). Then continue to the dashboard to submit a spend request.</p>
    </div>

    <div class="card">
        <h2>What your team can do before paying</h2>
        <ul>
            <li>One team, one card, up to 10 spend requests per month.</li>
            <li>View receipts, view fraud flags, view the rules.</li>
            <li>Editing stored rules and exporting the audit CSV are paid features.</li>
        </ul>
        <p class="muted"><a href="{{ route('rules.sample') }}">Read the sample rules first</a>.</p>
    </div>
@endsection
