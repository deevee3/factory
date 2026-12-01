@extends('layouts.app')

@section('title', 'Cooldown')

@section('content')
    @if ($loss)
        <div class="card">
            <h2>Hangover cost</h2>
            <p class="cost">${{ number_format($cost, 2) }}</p>
            <ul class="steps">
                <li>Loss: ${{ number_format($breakdown['loss_amount'], 2) }} on {{ $loss->platform }}</li>
                <li>Platform fee: ${{ number_format($breakdown['platform_fee'], 2) }}</li>
                <li>Time: {{ number_format($loss->hours_spent, 1) }} h × ${{ number_format($loss->hourly_value, 2) }} = ${{ number_format($breakdown['time_cost'], 2) }}</li>
                <li>Missed opportunity: ${{ number_format($breakdown['missed_opportunity'], 2) }}</li>
            </ul>
            <p><span class="flag {{ $riskFlag === 'No repeat-loss flag' ? 'cool' : '' }}">{{ $riskFlag }}</span></p>
            <p><strong>Recommended action:</strong> {{ $recommendation }}</p>
        </div>

        <div class="card">
            <h2>Choose one boundary action</h2>
            <p class="muted">One action, then mark it complete. That is the whole loop.</p>

            <form method="POST" action="{{ route('cooldown.action', $loss->id) }}" class="row">
                @csrf
                <select name="action_type" aria-label="Boundary action">
                    @foreach (App\Models\CooldownAction::ACTIONS as $type => $label)
                        <option value="{{ $type }}" {{ ($actions->first()?->action_type ?? 'pause') === $type ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="button">Set this action</button>
            </form>

            @if ($actions->isEmpty())
                <p class="muted">No action stored for this hangover yet.</p>
            @else
                <table>
                    <thead>
                        <tr><th>Action</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($actions as $action)
                            <tr>
                                <td>{{ $action->actionLabel() }}</td>
                                <td>
                                    @if ($action->isCompleted())
                                        <span class="done">Completed {{ $action->completed_at->format('M j, Y H:i') }}</span>
                                    @else
                                        <span class="open">Open — 24-hour pause</span>
                                    @endif
                                </td>
                                <td>
                                    @unless ($action->isCompleted())
                                        <form class="inline" method="POST" action="{{ route('cooldown.complete', $action->id) }}">
                                            @csrf
                                            <button type="submit" class="button cool">Mark complete</button>
                                        </form>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <p class="muted">
                Completed pauses this account: {{ $completedPauses }}
                @unless ($user->isPaid())
                    · the free plan includes {{ App\Services\HangoverRules::FREE_PAUSE_LIMIT }}
                @endunless
            </p>
        </div>
    @else
        <div class="card">
            <h2>Nothing to cool down yet</h2>
            <p class="muted">Log a hangover first — the cooldown page reads the cost and the risk flag from that log.</p>
            <div class="row" style="margin-top: 12px;">
                <a class="button" href="{{ route('logs.create') }}">Log a hangover</a>
                <a class="button secondary" href="{{ route('dashboard') }}">Dashboard</a>
            </div>
        </div>
    @endif
@endsection
