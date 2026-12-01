@extends('layouts.app')

@section('title', 'Ownership plan')

@section('content')
    <div class="card">
        <h2>Generate a 12-month ownership plan</h2>
        <p class="muted">Pick one active expense. OwnPath estimates the equity, scores the plan, and seeds the
            checklist steps from the matching keyword rule.</p>

        @if ($expenses->isEmpty())
            <p class="muted">No active expenses yet — <a href="{{ route('expenses') }}">add one</a> first.</p>
        @else
            <form method="POST" action="{{ route('plans.store') }}" class="row">
                @csrf
                <label for="expense_id">Expense</label>
                <select id="expense_id" name="expense_id" required>
                    @foreach ($expenses as $expense)
                        <option value="{{ $expense->id }}">
                            {{ $expense->expense_name }} — ${{ number_format($expense->monthly_cost, 0) }}/month
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="button">Generate plan</button>
            </form>
        @endif
    </div>

    @foreach ($plans as $plan)
        <div class="card">
            <h2>Plan: {{ $plan->expense->expense_name }}</h2>
            <p class="number">
                Estimated equity after 12 months: <strong>${{ number_format($plan->estimated_equity, 0) }}</strong>
                · 12-month estimate score: <strong>{{ $plan->ownership_score }}</strong>
                · current progress score: <strong>{{ $plan->progressScore() }}</strong>
            </p>
            <div class="progress"><span style="width: {{ $plan->progressScore() }}%"></span></div>
            <p><strong>Next action:</strong> {{ $plan->next_action }}</p>

            <h3>Checklist</h3>
            @if (auth()->user()->isPaid())
                <ul class="checklist">
                    @foreach ($plan->actions as $action)
                        <li>
                            <form class="inline" method="POST" action="{{ route('plan.action', [$plan, $action->id]) }}">
                                @csrf
                                <button type="submit" class="button {{ $action->done ? 'secondary' : 'accent' }}">
                                    {{ $action->done ? 'Reopen' : 'Mark done' }}
                                </button>
                            </form>
                            <span class="{{ $action->done ? 'done' : '' }}">
                                {{ $action->action_name }}
                                @if ($action->done)
                                    <span class="muted">— done {{ $action->completed_at->toDateString() }}</span>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
                <div class="row" style="margin-top: 12px;">
                    <a class="button" href="{{ route('progress', $plan) }}">Progress review</a>
                </div>
            @else
                <p class="muted">
                    The $29 Ownership Plan unlocks the full checklist and the monthly progress review for this plan.
                    Steps ready: {{ $plan->actions->count() }}
                    ({{ implode(', ', $plan->actions->pluck('action_name')->all()) }}).
                </p>
                <div class="row" style="margin-top: 12px;">
                    <a class="button" href="{{ route('billing') }}">Unlock the Ownership Plan</a>
                </div>
            @endif
        </div>
    @endforeach

    @if ($plans->isEmpty())
        <div class="card">
            <p class="muted">No plans yet. Add an expense, then generate one above.</p>
        </div>
    @endif
@endsection
