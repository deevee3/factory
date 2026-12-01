@extends('layouts.app')

@section('title', 'Weekly review')

@section('content')
    <div class="card">
        <h2>Weekly review</h2>
        <p class="muted">Week of {{ $weekStart->toDateString() }} — aggregated from the logs stored in the database.</p>
        <p class="cost">${{ number_format($review->total_loss, 2) }} lost this week</p>
        <table>
            <thead>
                <tr><th>Trigger</th><th>Logs</th></tr>
            </thead>
            <tbody>
                @forelse ($triggers as $emotion => $count)
                    <tr>
                        <td>{{ $emotion }}</td>
                        <td>{{ $count }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2">No logs this week.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <p>
            Completed pauses: <span class="done">{{ $review->completed_pauses }}</span>
            · Deposit limits still due: <span class="open">{{ $review->overdue_limits }}</span>
        </p>
    </div>

    <div class="card">
        <h2>This week's logs</h2>
        @if ($losses->isEmpty())
            <p class="muted">No hangover logged this week. That is the outcome the app is aiming for.</p>
        @else
            <table>
                <thead>
                    <tr><th>Date</th><th>Platform</th><th>Loss</th><th>Trigger</th><th>Cost</th></tr>
                </thead>
                <tbody>
                    @foreach ($losses as $loss)
                        <tr>
                            <td>{{ $loss->loss_time->format('Y-m-d') }}</td>
                            <td>{{ $loss->platform }}</td>
                            <td class="money">${{ number_format($loss->loss_amount, 2) }}</td>
                            <td>{{ $loss->emotion }}</td>
                            <td class="money">${{ number_format($loss->cost(), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Deposit-limit compliance</h2>
        @if ($openLimits->isEmpty())
            <p class="muted">Nothing due. Every limit on the list is set.</p>
        @else
            <ul class="steps">
                @foreach ($openLimits as $limit)
                    <li>
                        ${{ number_format($limit->limit_amount, 2) }} due {{ $limit->due_date->toDateString() }}
                        @if ($limit->isOverdue())
                            <span class="open">overdue</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card">
        <h2>History</h2>
        <table>
            <thead>
                <tr><th>Week</th><th>Total loss</th><th>Pauses completed</th><th>Limits overdue</th></tr>
            </thead>
            <tbody>
                @foreach ($reviews as $past)
                    <tr>
                        <td>{{ $past->week_start->toDateString() }}</td>
                        <td class="money">${{ number_format($past->total_loss, 2) }}</td>
                        <td>{{ $past->completed_pauses }}</td>
                        <td>{{ $past->overdue_limits }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
