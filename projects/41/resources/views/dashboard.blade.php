@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h2>Welcome back, {{ $user->name }}</h2>
        <p class="muted">{{ $user->email }}</p>
        <div class="row" style="margin-top: 10px;">
            @if ($user->isPaid())
                <span class="badge">Ownership Plan — unlocked</span>
            @else
                <span class="badge free">Free tracker</span>
                <a href="{{ route('billing') }}">Unlock the full plan for $29</a>
            @endif
        </div>
    </div>

    <div class="card">
        <h2>Ownership score</h2>
        @if ($currentPlan)
            <p class="score">{{ $ownershipScore }}</p>
            <div class="progress"><span style="width: {{ $ownershipScore }}%"></span></div>
            <p class="muted">
                Plan for <strong>{{ $currentPlan->expense->expense_name }}</strong>:
                <span class="number">${{ number_format($currentPlan->estimated_equity, 0) }}</span>
                estimated equity after 12 months (12 × <span class="number">${{ number_format($currentPlan->expense->monthly_cost, 0) }}</span>
                × <span class="number">{{ $currentPlan->expense->equity_share }}%</span>).
                Estimate score: <span class="number">{{ $currentPlan->ownership_score }}</span>.
            </p>
            <p><strong>Next action:</strong> {{ $currentPlan->next_action }}</p>
            <p class="muted">
                Plan status: active plan ·
                {{ auth()->user()->isPaid() ? 'Ownership Plan unlocked' : 'Free tracker' }}
            </p>
            @if ($latestReview)
                <p class="muted">
                    Latest review: <strong>month {{ $latestReview->month_number }}</strong>
                    — {{ $latestReview->notes }}
                    (<span class="number">{{ $latestReview->score_snapshot }}</span> score at the time)
                </p>
            @endif
            <div class="row" style="margin-top: 12px;">
                <a class="button" href="{{ route('plan', $currentPlan) }}">Ownership plan</a>
                <a class="button secondary" href="{{ route('progress', $currentPlan) }}">Progress review</a>
            </div>
        @else
            <p>No plan yet. Add an expense, then generate a 12-month ownership plan for it.</p>
            <div class="row" style="margin-top: 12px;">
                <a class="button" href="{{ route('expenses') }}">Add an expense</a>
                <a class="button secondary" href="{{ route('plans') }}">Generate a plan</a>
            </div>
        @endif
    </div>

    <div class="card">
        <h2>Active expenses</h2>
        <p class="muted">
            <span class="number">{{ $expenses->count() }}</span> tracked
            · <span class="number">${{ number_format($monthlyTotal, 0) }}</span> per month
        </p>
        @if ($expenses->count())
            <table>
                <thead>
                    <tr>
                        <th>Expense</th>
                        <th>Monthly</th>
                        <th>Equity share</th>
                        <th>Estimated equity</th>
                        <th>Next action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($expenses as $expense)
                        <tr>
                            <td>{{ $expense->expense_name }}</td>
                            <td class="number">${{ number_format($expense->monthly_cost, 0) }}</td>
                            <td class="number">{{ $expense->equity_share }}%</td>
                            <td class="number">${{ number_format($expense->estimated_equity(), 0) }}</td>
                            <td>{{ $expense->next_action }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <div class="row" style="margin-top: 12px;">
            <a class="button secondary" href="{{ route('expenses') }}">Expenses</a>
            <a class="button secondary" href="{{ route('plans') }}">Plan</a>
            <a class="button secondary" href="{{ route('settings') }}">Settings</a>
            <a class="button secondary" href="{{ route('billing') }}">Billing</a>
        </div>
    </div>
@endsection
