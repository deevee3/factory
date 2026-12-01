@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h2>{{ $user->display_name ?: $user->email }}</h2>
        <p class="muted">
            Plan: {{ ucfirst($user->plan) }}
            @if ($user->pilot_org_id)
                · pilot seat: {{ $user->pilot_org_id }}
            @endif
            · signed in with Albert Pass · member since {{ $user->created_at->toDateString() }}
        </p>
    </div>

    @if ($latestLoss)
        <div class="card">
            <h2>Latest hangover log</h2>
            <p class="cost">${{ number_format($cost, 2) }} hangover cost</p>
            <table>
                <thead>
                    <tr><th>Loss</th><th>Platform</th><th>Time</th><th>Hours</th><th>Hourly value</th><th>Missed</th><th>Trigger</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="money">${{ number_format($latestLoss->loss_amount, 2) }}</td>
                        <td>{{ $latestLoss->platform }}</td>
                        <td>{{ $latestLoss->loss_time->format('M j, Y H:i') }}</td>
                        <td>{{ number_format($latestLoss->hours_spent, 1) }} h</td>
                        <td>${{ number_format($latestLoss->hourly_value, 2) }}</td>
                        <td>${{ number_format($latestLoss->missed_opportunity, 2) }}</td>
                        <td>{{ $latestLoss->emotion }}</td>
                    </tr>
                </tbody>
            </table>
            <p class="muted">
                = ${{ number_format($breakdown['loss_amount'], 2) }} loss
                + ${{ number_format($breakdown['platform_fee'], 2) }} platform fee
                + ${{ number_format($breakdown['time_cost'], 2) }} time
                + ${{ number_format($breakdown['missed_opportunity'], 2) }} missed opportunity
            </p>
            <p>
                <span class="flag {{ $riskFlag === 'No repeat-loss flag' ? 'cool' : '' }}">{{ $riskFlag }}</span>
            </p>
            <p><strong>Recommended cooldown:</strong> {{ $recommendation }}</p>
            <div class="row" style="margin-top: 14px;">
                <a class="button" href="{{ route('cooldown.loss', $latestLoss->id) }}">Do the cooldown</a>
                <a class="button secondary" href="{{ route('logs.create') }}">Log another loss</a>
            </div>
        </div>
    @else
        <div class="card">
            <h2>No hangover logged yet</h2>
            <p class="muted">Log the loss you just took. The ledger turns it into a number you can look at before the next bet or trade.</p>
            <p><span class="flag cool">No repeat-loss flag</span></p>
        </div>
    @endif

    <div class="card">
        <h2>Quick log</h2>
        @if ($logLimitReached)
            <p class="muted">
                The free plan includes one log. Upgrade to Hangover Recovery ($9/mo) to keep
                logging, unlock the logbook, the deposit-limit due list, and the weekly review.
            </p>
        @endif
        <form method="POST" action="{{ route('logs.store') }}">
            @csrf
            <label for="loss_amount">Loss amount ($)</label>
            <input type="number" id="loss_amount" name="loss_amount" min="0.01" step="0.01" required>

            <label for="platform">Platform</label>
            <select id="platform" name="platform" required>
                @foreach ($platforms as $platform)
                    <option value="{{ $platform->platform }}">{{ ucfirst($platform->platform) }} (${{ number_format($platform->fee, 2) }} fee)</option>
                @endforeach
            </select>

            <label for="hours_spent">Hours spent</label>
            <input type="number" id="hours_spent" name="hours_spent" min="0" max="24" step="0.5" required>

            <label for="emotion">Emotional trigger</label>
            <select id="emotion" name="emotion" required>
                <option value="anger">Anger</option>
                <option value="regret">Regret</option>
                <option value="fomo">FOMO</option>
                <option value="revenge_trade">Revenge trade</option>
            </select>

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Log it</button>
                <a class="button secondary" href="{{ route('logs.create') }}">Full log form</a>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Where to go next</h2>
        <p><a href="{{ route('cooldown') }}">Cooldown</a> — pick one boundary action and mark the pause complete.</p>
        <p><a href="{{ route('logbook') }}">Logbook</a> — every log, filterable by date, platform, and trigger (paid).</p>
        <p><a href="{{ route('deposit-limits') }}">Deposit-limit due list</a> — limits with due dates (paid).</p>
        <p><a href="{{ route('weekly-review') }}">Weekly review</a> — losses, triggers, pauses, and limit compliance (paid).</p>
        <p><a href="{{ route('billing') }}">Billing</a> — plan status and payment history.</p>
    </div>
@endsection
