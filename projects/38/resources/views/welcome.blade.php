@extends('layouts.app')

@section('title', 'Log the loss, see the real cost')

@section('content')
    <div class="card">
        <h1>{{ config('theme.name') }}</h1>
        <p>{{ config('theme.tagline') }}</p>
        <p class="muted">
            You lost money on a bet or a trade. The part that hurts is not the number on the
            screen — it is the hours, the fees, and the thing you would have done with that
            money. Log the loss, and the ledger shows the whole cost before you make the
            next click.
        </p>
        <div class="row" style="margin-top: 16px;">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Go to my dashboard</a>
            @else
                <a class="button" href="{{ route('login') }}">Sign in with Albert Pass</a>
            @endauth
        </div>
    </div>

    <div class="card">
        <h2>How the hangover cost is calculated</h2>
        <p>
            Loss + platform fee + hours spent × your hourly value + the opportunity you
            missed. The fees and rules below are stored in the app's database, not printed
            on the page.
        </p>
        <table>
            <thead>
                <tr><th>Platform</th><th>Stored fee</th></tr>
            </thead>
            <tbody>
                @foreach ($platforms as $platform)
                    <tr>
                        <td>{{ ucfirst($platform->platform) }}</td>
                        <td class="money">${{ number_format($platform->fee, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="muted">
            Hourly value is yours. Leave it blank and the ledger uses the value saved in
            your settings, or the $25 fallback.
        </p>
    </div>

    <div class="card">
        <h2>Sample result — Marcus, 24, sports bettor</h2>
        @if ($sampleLoss)
            <p class="cost">${{ number_format($sampleCost, 2) }} hangover cost</p>
            <ul class="steps">
                <li>Loss: ${{ number_format($sampleBreakdown['loss_amount'], 2) }} ({{ $sampleLoss->platform }}, {{ $sampleLoss->loss_time->format('M j, Y H:i') }})</li>
                <li>Platform fee: ${{ number_format($sampleBreakdown['platform_fee'], 2) }}</li>
                <li>Time: {{ number_format($sampleLoss->hours_spent, 1) }} h × ${{ number_format($sampleLoss->hourly_value, 2) }} = ${{ number_format($sampleBreakdown['time_cost'], 2) }}</li>
                <li>Missed opportunity: ${{ number_format($sampleBreakdown['missed_opportunity'], 2) }}</li>
                <li>Risk flag: {{ $sampleRisk }}</li>
                <li>Recommended action: {{ $sampleRecommendation }}</li>
            </ul>
            <p class="muted">This is seeded data read from the database, calculated by the same rules your own logs use.</p>
        @else
            <p class="muted">No sample data loaded. Run <code>php artisan migrate</code> to seed it.</p>
        @endif
    </div>

    <div class="card">
        <h2>What each plan gives you</h2>
        <table>
            <thead>
                <tr><th>Plan</th><th>What you get</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>Free</td>
                    <td>One hangover log, the current recommendation, one 24-hour pause.</td>
                </tr>
                <tr>
                    <td>Hangover Recovery — $9/mo</td>
                    <td>Unlimited logs, the full logbook, the deposit-limit due list, the weekly review.</td>
                </tr>
                <tr>
                    <td>Gamblers Anonymous pilot — $250 one-time</td>
                    <td>A pilot seat for an organisation, with the paid features for its members.</td>
                </tr>
            </tbody>
        </table>
        <p class="muted">The core loop: log the loss, read the cost, pick one boundary action, mark it done.</p>
    </div>
@endsection
