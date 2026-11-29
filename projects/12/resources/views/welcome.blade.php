@extends('layouts.app')

@section('title', 'Spend controls for agents')

@section('content')
    <div class="card">
        <h1>{{ config('theme.name') }}</h1>
        <p>{{ config('theme.tagline') }}</p>
        <p class="muted">Your agents get virtual cards. SpendGate decides what they may spend on the card:
            the budget, the daily limit, the merchant category, and the fraud keywords decide every request
            before the money moves — and every decision leaves a receipt and an audit trail.</p>
        <div class="row" style="margin-top: 16px;">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Go to dashboard</a>
            @else
                <a class="button" href="{{ route('login') }}">Sign in with Albert Pass</a>
            @endauth
            <a class="button secondary" href="{{ route('rules.sample') }}">View sample rules</a>
            <a class="button secondary" href="#plans">View pricing</a>
        </div>
    </div>

    <div class="card">
        <h2>The core loop</h2>
        <ol>
            <li>Sign in with your team's Albert Pass identity — SpendGate creates the team and seeds its rules.</li>
            <li>Submit a spend request: amount, merchant, merchant category, purpose, card, context.</li>
            <li>The rule engine scores it server-side and approves, limits, or denies it.</li>
            <li>The card budget updates, a receipt is issued for approved or limited spend, and a fraud flag is raised when the score reaches 80.</li>
        </ol>
    </div>

    <div class="card">
        <h2>Sample decisions from the seeded ledger</h2>
        <p class="muted">Read straight from <code>spendgate_requests</code>, <code>spendgate_receipts</code>,
            and <code>spendgate_fraud_flags</code> — the three requests the PRD uses as the usage check.</p>
        @if ($sampleRequests->isEmpty())
            <p class="muted">No sample requests yet. Run <code>php artisan migrate</code>.</p>
        @else
            <table>
                <thead>
                    <tr><th>Merchant</th><th>Category</th><th>Requested</th><th>Decision</th><th>Score</th><th>Approved</th><th>Flag</th></tr>
                </thead>
                <tbody>
                    @foreach ($sampleRequests as $request)
                        <tr>
                            <td>{{ $request->merchant }}</td>
                            <td>{{ $request->merchant_category }}</td>
                            <td class="number">${{ number_format($request->amount, 2) }}</td>
                            <td><span class="badge {{ $request->decision }}">{{ $request->decision }}</span></td>
                            <td class="number">{{ $request->score }}</td>
                            <td class="number">${{ number_format($request->approved_amount, 2) }}</td>
                            <td>{{ $request->flags()->count() ? 'raised' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <p class="muted">Sign in to run your own requests against your own rules.</p>
    </div>

    <div class="card" id="plans">
        <h2>Plans</h2>
        <table>
            <thead>
                <tr><th>Plan</th><th>Price</th><th>Agent spend covered</th><th>What it unlocks</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>Free</td>
                    <td class="number">$0</td>
                    <td class="number">${{ (int) $planLimits->firstWhere('plan_name', 'free')?->monthly_limit ?? 0 }}/mo</td>
                    <td>One team, one card, 10 spend requests per month, receipts, and read-only rules.</td>
                </tr>
                @foreach ($plans as $planKey => $plan)
                    <tr>
                        <td>{{ $plan['name'] }}</td>
                        <td class="number">{{ $plan['price'] }}</td>
                        <td class="number">${{ number_format($plan['monthly_limit']) }}/mo</td>
                        <td>Editable rules, unlimited requests within the plan limit, audit CSV export, API keys.</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="muted">Checkout runs through Stripe and only starts after you sign in.</p>
    </div>
@endsection
