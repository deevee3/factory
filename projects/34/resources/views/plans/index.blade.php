@extends('layouts.app')

@section('title', 'Swap plan')

@section('content')
    <div class="card">
        <h1>Swap plan</h1>
        <p class="muted">
            Turn one flagged item into a weekly plan. Pick a swap, choose the day
            the week starts, and mark the step done when you make the swap.
            @if (! $user->isPaid())
                Free plan: {{ $planLimit }} plan.
            @endif
        </p>

        @if ($swaps->isEmpty())
            <p class="muted">No swaps yet. Open an item and press “Try swap”.</p>
        @else
            <form method="POST" action="{{ route('plans.store') }}" style="margin-top: 12px;">
                @csrf
                <label for="swap_id">Swap to plan</label>
                <select id="swap_id" name="swap_id">
                    @foreach ($swaps as $swap)
                        <option value="{{ $swap->id }}">
                            {{ $swap->item->name }} → {{ $swap->swap_text }}
                        </option>
                    @endforeach
                </select>
                <label for="week_start">Week starts on</label>
                <input type="date" id="week_start" name="week_start" value="{{ now()->toDateString() }}">
                <label for="reminder_day">Reminder</label>
                <select id="reminder_day" name="reminder_day">
                    @foreach (['monday','tuesday','wednesday','thursday','friday','saturday','sunday'] as $day)
                        <option value="{{ $day }}">{{ ucfirst($day) }}</option>
                    @endforeach
                </select>
                <div class="row" style="margin-top: 10px;">
                    <button type="submit" class="button">Create weekly plan</button>
                </div>
            </form>
        @endif
    </div>

    <div class="card">
        <h2>Your swaps</h2>
        @if ($swaps->isEmpty())
            <p class="muted">Nothing here yet.</p>
        @else
            <table>
                <thead>
                    <tr><th>Item</th><th>Swap</th><th>Start</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @foreach ($swaps as $swap)
                        <tr>
                            <td><a href="{{ route('items.show', $swap->item) }}">{{ $swap->item->name }}</a></td>
                            <td>{{ $swap->swap_text }}</td>
                            <td>{{ $swap->start_date ? $swap->start_date->toDateString() : '—' }}</td>
                            <td><span class="badge {{ $swap->status === 'completed' ? 'done' : 'watch' }}">{{ $swap->status }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Weekly plans</h2>
        @if ($plans->isEmpty())
            <p class="muted">No weekly plans yet.</p>
        @else
            @foreach ($plans as $plan)
                <h3>Week of {{ $plan->week_start->toDateString() }} · reminder {{ ucfirst($plan->reminder_day) }}</h3>
                <table>
                    <thead>
                        <tr><th>Step</th><th>Due</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($plan->steps as $step)
                            <tr>
                                <td>{{ $step->item->name }} → {{ $step->swap_text }}</td>
                                <td>{{ $step->due_date ? $step->due_date->toDateString() : '—' }}</td>
                                <td><span class="badge {{ $step->status === 'done' ? 'done' : 'watch' }}">{{ $step->status }}</span></td>
                                <td>
                                    @if ($step->status !== 'done')
                                        <form class="inline" method="POST" action="{{ route('plans.step.done', $step) }}">
                                            @csrf
                                            <button type="submit" class="button secondary">Mark done</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endforeach
        @endif
    </div>
@endsection
