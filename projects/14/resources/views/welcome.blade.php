@extends('layouts.app')

@section('title', 'One confident pick')

@section('content')
    <div class="hero">
        <h1>{{ config('theme.name') }}</h1>
        <p>{{ config('theme.tagline') }}</p>
        <div class="row">
            @auth
                <a class="button accent" href="{{ route('dashboard') }}">Get one pick</a>
                <a class="button secondary" href="{{ route('billing') }}">Unlock unlimited asks</a>
            @else
                <a class="button accent" href="{{ route('login') }}">Get one pick</a>
                <a class="button secondary" href="{{ route('billing') }}">See pricing</a>
            @endauth
        </div>
    </div>

    <div class="card">
        <h2>How it works</h2>
        <p>1. Tell D'Vaughn the city, occasion, budget band, vibe and dietary need.</p>
        <p>2. One pick comes back, with a reason — not a list, not reviews, not sponsored links.</p>
        <p>3. Rate it. The curator keeps the recommendation table by hand.</p>
        <p class="rules">Matching is deterministic: exact match on city, occasion, budget band, vibe and dietary need, then the closest city and occasion. No algorithm, no live search.</p>
    </div>

    <div class="card">
        <h2>Sample picks from the curator's table</h2>
        @if ($samples->isEmpty())
            <p class="muted">No recommendations yet. Run <code>php artisan migrate</code> to load the seed table.</p>
        @else
            @foreach ($samples as $sample)
                <div class="pick">
                    <strong>{{ $sample->pick_name }}</strong>
                    <div class="muted">{{ $sample->city }} · {{ $sample->occasion }} · {{ $sample->budget_band }} · {{ $sample->vibe }} · {{ $sample->dietary_need }}</div>
                    <p>{{ $sample->reason }}</p>
                </div>
            @endforeach
        @endif
    </div>

    <div class="card">
        <h2>Pricing</h2>
        <table>
            <thead>
                <tr><th>Plan</th><th>Price</th><th>What you get</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>One confident pick</td>
                    <td>$5</td>
                    <td>One ask, one curator answer within 24 hours.</td>
                </tr>
                <tr>
                    <td>Unlimited asks</td>
                    <td>$15/mo</td>
                    <td>As many asks as you want while the subscription is active.</td>
                </tr>
            </tbody>
        </table>
        <div class="row" style="margin-top: 14px;">
            <a class="button" href="{{ route('login') }}">Sign in with Albert Pass</a>
            <a class="button secondary" href="{{ route('health') }}">Check app + database health</a>
        </div>
    </div>
@endsection
