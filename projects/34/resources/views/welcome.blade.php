@extends('layouts.app')

@section('title', 'Food and toxin awakening')

@section('content')
    <div class="card">
        <h1>{{ config('theme.name') }}</h1>
        <p>{{ config('theme.tagline') }}</p>
        <p class="muted">
            Enter a food, a product, or a habit. Clear Plate shows the common
            concerns behind it in plain language, then offers one practical swap
            you can try this week. No fear-mongering, no diagnosis — just a
            clearer plate.
        </p>
        <div class="row" style="margin-top: 14px;">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Go to dashboard</a>
            @else
                <a class="button" href="{{ route('login') }}">Sign in with Albert Pass</a>
            @endauth
            <a class="button secondary" href="{{ route('billing') }}">Pricing</a>
            <a class="button secondary" href="{{ route('help') }}">How scoring works</a>
        </div>
    </div>

    <div class="card">
        <h2>The loop, in three steps</h2>
        <ol>
            <li>Enter a food, product, or habit.</li>
            <li>See simple flags: ultra-processed, additives, plastic packaging, high sugar, inflammatory ingredients.</li>
            <li>Get one practical swap, try it, and log how you feel.</li>
        </ol>
        <h3>What each flag is worth (read from the database)</h3>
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
        <p class="note">Bands: 0–1 low concern, 2–3 watch, 4+ swap now. Every flag is a common concern, not a diagnosis.</p>
    </div>

    <div class="card">
        <h2>Sample items</h2>
        @if ($samples->isEmpty())
            <p class="muted">No sample items yet — run <code>php artisan migrate</code>.</p>
        @else
            <table>
                <thead>
                    <tr><th>Item</th><th>Flags</th><th>Score</th><th>Plain concern</th><th>Safer swap</th></tr>
                </thead>
                <tbody>
                    @foreach ($samples as $sample)
                        <tr>
                            <td><a href="{{ route('items.show', $sample) }}">{{ $sample->name }}</a></td>
                            <td>{{ implode(', ', $sample->flags()) }}</td>
                            <td class="number">{{ $sample->score }}</td>
                            <td>{{ $sample->concern_text }}</td>
                            <td>{{ $sample->safer_swap }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Plans</h2>
        <table>
            <thead>
                <tr><th>Plan</th><th>Price</th><th>What you get</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>Free</td>
                    <td class="number">$0</td>
                    <td>The sample items, 5 saved items, 1 swap plan, and 3 feeling logs.</td>
                </tr>
                <tr>
                    <td>Pilot</td>
                    <td class="number">$9/mo</td>
                    <td>The full item database, unlimited saves, weekly swap plans, full tracker history, and data export.</td>
                </tr>
            </tbody>
        </table>
        <p class="note">Checkout runs through Stripe and only starts after you sign in.</p>
    </div>
@endsection
