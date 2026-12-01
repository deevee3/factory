@extends('layouts.app')

@section('title', 'Expenses')

@section('content')
    <div class="card">
        <h2>Add a recurring expense</h2>
        <p class="muted">OwnPath matches the keyword against the built-in rules and works out the equity share and
            the next action.</p>
        <form method="POST" action="{{ route('expenses.store') }}">
            @csrf
            <label for="expense_name">Expense name</label>
            <input type="text" id="expense_name" name="expense_name" value="{{ old('expense_name') }}" required>

            <label for="monthly_cost">Monthly cost (USD)</label>
            <input type="number" id="monthly_cost" name="monthly_cost" min="0" step="1" value="{{ old('monthly_cost') }}" required>

            <label for="keyword">Keyword (optional — rent, car, software, streaming, equipment)</label>
            <input type="text" id="keyword" name="keyword" value="{{ old('keyword') }}">

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save expense</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Your expenses</h2>
        <p class="muted">
            <span class="number">{{ $activeCount }}</span> active
            · <span class="number">${{ number_format($totalMonthly, 0) }}</span> per month
        </p>

        @foreach ($expenses as $expense)
            <div class="card" style="background: transparent; border: 1px solid #d8d3c8;">
                <h3>{{ $expense->expense_name }} @if (! $expense->active) <span class="muted">(removed)</span> @endif</h3>
                <p class="number">
                    ${{ number_format($expense->monthly_cost, 0) }}/month
                    × 12 × {{ $expense->equity_share }}%
                    = ${{ number_format($expense->estimated_equity(), 0) }} estimated equity
                    · score {{ $expense->estimated_score() }}
                </p>
                <p class="muted"><strong>Next action:</strong> {{ $expense->next_action }}</p>

                @if ($expense->active)
                    <form method="POST" action="{{ route('expenses.update', $expense) }}">
                        @csrf
                        @method('PUT')
                        <label for="name-{{ $expense->id }}">Edit name</label>
                        <input type="text" id="name-{{ $expense->id }}" name="expense_name" value="{{ $expense->expense_name }}" required>

                        <label for="cost-{{ $expense->id }}">Edit monthly cost</label>
                        <input type="number" id="cost-{{ $expense->id }}" name="monthly_cost" min="0" step="1" value="{{ (int) $expense->monthly_cost }}" required>

                        <label for="keyword-{{ $expense->id }}">Edit keyword</label>
                        <input type="text" id="keyword-{{ $expense->id }}" name="keyword" value="{{ $expense->keyword }}">

                        <div class="row" style="margin-top: 10px;">
                            <button type="submit" class="button">Update</button>
                        </div>
                    </form>

                    <form class="inline" method="POST" action="{{ route('expenses.delete', $expense) }}"
                          onsubmit="return confirm('Remove this expense from your tracker?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="button danger">Remove</button>
                    </form>
                @endif
            </div>
        @endforeach

        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('plans') }}">Generate an ownership plan</a>
        </div>
    </div>

    <div class="card">
        <h3>Keyword rules</h3>
        <table>
            <thead>
                <tr>
                    <th>Keyword</th>
                    <th>Equity share</th>
                    <th>Next action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rules as $rule)
                    <tr>
                        <td>{{ $rule->keyword }}</td>
                        <td class="number">{{ $rule->equity_share }}%</td>
                        <td>{{ $rule->next_action }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="muted">Estimates only — the equity figures are what the rules predict, not a guarantee.</p>
    </div>
@endsection
