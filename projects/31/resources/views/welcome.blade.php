@extends('layouts.app')

@section('content')
    <div class="card">
        <h1>{{ config('theme.name') }}</h1>
        <p>{{ config('theme.tagline') }}</p>
        <p>Your creatives die in 10 days. {{ config('theme.name') }} keeps the loop running: import what is actually
            converting in the ad account, pick the winner, and get a pack of fresh UGC and static variations to test —
            5 free, 20 on Starter, 100 on Full.</p>
        <div class="row" style="margin-top: 16px;">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Go to dashboard</a>
            @else
                <a class="button" href="{{ route('login') }}">Sign in</a>
            @endauth
            <a class="button secondary" href="#plans">View plans</a>
            <a class="button secondary" href="{{ route('pilot.start') }}">Start pilot</a>
        </div>
        <p class="muted">Sign-in is Albert Pass (WorkOS). The pilot is proof-only: no ad spend, no charge.</p>
    </div>

    <div class="card">
        <h2>Sample brief pack (default winner W1)</h2>
        @if ($sample === [])
            <p class="muted">No seed data loaded yet. Run <code>php artisan migrate --seed</code> to ship the
                competitor winners, variation rules, and phrase maps.</p>
        @else
            <p class="muted mono">Winner {{ $sampleWinner->winner_id }} — “{{ $sampleWinner->hook }}” ({{ $sampleWinner->format }},
                {{ $sampleWinner->active_days }} days active). Rules from the rule library, applied to that winner.</p>
            <table>
                <thead>
                    <tr><th>#</th><th>Hook</th><th>Body</th><th>CTA</th><th>Preview label</th></tr>
                </thead>
                <tbody>
                    @foreach ($sample as $row)
                        <tr>
                            <td>{{ $row['variation_number'] }}</td>
                            <td class="mono">{{ $row['hook'] }}</td>
                            <td class="mono">{{ $row['body'] }}</td>
                            <td class="mono">{{ $row['cta'] }}</td>
                            <td>{{ $row['preview_label'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div id="plans" class="card">
        <h2>Plans</h2>
        @if ($plans->isEmpty())
            <p class="muted">Plan limits are not loaded yet — run <code>php artisan migrate --seed</code>.</p>
        @else
            <table>
                <thead>
                    <tr><th>Plan</th><th>Price</th><th>Variations / week</th><th>Ad accounts</th><th>Weekly packs</th></tr>
                </thead>
                <tbody>
                    @foreach ($plans as $plan)
                        <tr>
                            <td>{{ ucfirst($plan->plan) }}</td>
                            <td>{{ $plan->plan === 'free' ? '$0 (pilot)' : ($plan->plan === 'sprint' ? '$2,520 flat' : ($plan->plan === 'starter' ? '$500/week' : '$1,500/week')) }}</td>
                            <td>{{ $plan->max_variations }}</td>
                            <td>{{ $plan->max_ad_accounts }}</td>
                            <td>{{ $plan->max_weekly_packs }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <p class="muted">Checkout runs through Stripe after sign-in. The free pilot creates no charge.</p>
    </div>

    <div class="card">
        <h2>What it does not do</h2>
        <p class="muted">No Meta, TikTok, or ad-account connection, and no live scoring: you import the creatives that
            are converting. Renders are labelled honestly — the pilot runs hand-run / Motion Bot / vidbot until
            M4 Phase 1 is verified live.</p>
    </div>
@endsection
