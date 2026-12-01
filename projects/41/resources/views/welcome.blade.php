@extends('layouts.app')

@section('content')
    <div class="card">
        <h1>{{ config('theme.name') }}</h1>
        <p>{{ config('theme.tagline') }}</p>
        <p class="muted">You rent the apartment, lease the car, stream the music, and subscribe to the software.
            OwnPath picks one recurring expense, works out how much of it could become yours, and gives you the
            next practical step. Plain, neighborhood tool — not a finance platform.</p>
        <div class="row" style="margin-top: 16px;">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Go to dashboard</a>
            @else
                <a class="button" href="{{ route('login') }}">Sign in with Albert Pass</a>
            @endauth
        </div>
    </div>

    <div class="card">
        <h2>Ownership calculator</h2>
        <p class="muted">Runs on the built-in keyword rules. No account needed to try it; saving an expense or a
            plan needs a signed-in user.</p>

        <form method="POST" action="{{ route('calculator') }}" class="row">
            @csrf
            <label for="expense_name">Expense</label>
            <input type="text" id="expense_name" name="expense_name" value="{{ old('expense_name', 'Rent') }}" required>

            <label for="monthly_cost">Monthly cost (USD)</label>
            <input type="number" id="monthly_cost" name="monthly_cost" min="0" step="1" value="{{ old('monthly_cost', 1200) }}" required>

            <label for="keyword">Keyword (rent, car, software, streaming, equipment…)</label>
            <input type="text" id="keyword" name="keyword" value="{{ old('keyword', 'rent') }}">

            <button type="submit" class="button">Estimate my ownership</button>
        </form>

        @if ($estimate)
            <div class="row" style="margin-top: 16px;">
                <span class="score">{{ $estimate['ownership_score'] }}</span>
                <span class="muted">ownership score for {{ $estimate['expense_name'] }}</span>
            </div>
            <div class="progress"><span style="width: {{ $estimate['ownership_score'] }}%"></span></div>
            <p class="muted" style="margin-top: 10px;">
                <span class="number">${{ number_format($estimate['monthly_cost'], 0) }}</span>/month
                × 12 months × <span class="number">{{ $estimate['equity_share'] }}%</span>
                = <strong class="number">${{ number_format($estimate['estimated_equity'], 0) }}</strong>
                estimated equity after 12 months (an estimate, not a guarantee).
            </p>
            <p><strong>Next action:</strong> {{ $estimate['next_action'] }}</p>
            <p class="muted">Sign in to save this as an expense and generate a 12-month plan.</p>
        @endif
    </div>

    <div class="card">
        <h2>What the rules say, on real expenses</h2>
        <table>
            <thead>
                <tr>
                    <th>Expense</th>
                    <th>Monthly</th>
                    <th>Equity share</th>
                    <th>Estimated equity (12 mo)</th>
                    <th>Score</th>
                    <th>Next action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($samples as $sample)
                    <tr>
                        <td>{{ $sample->expense_name }}</td>
                        <td class="number">${{ number_format($sample->monthly_cost, 0) }}</td>
                        <td class="number">{{ $sample->equity_share }}%</td>
                        <td class="number">${{ number_format($sample->estimated_equity, 0) }}</td>
                        <td class="number">{{ $sample->ownership_score }}</td>
                        <td>{{ $sample->next_action }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="muted">Free tracker: add expenses, see the estimate, save a plan. The $29 Ownership Plan adds the
            full checklist and the monthly progress review.</p>
    </div>
@endsection
