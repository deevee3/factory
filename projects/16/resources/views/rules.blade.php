@extends('layouts.app')

@section('title', 'Co-op rules')

@section('content')
    <div class="card">
        <h1>Co-op rule table ({{ config('factory.schema') }}.lobster_rules)</h1>
        <p class="muted">Project owner/admin only. These stored rules are what the rule engine
        matches every logged trip against.</p>

        <form method="POST" action="{{ route('rules.store') }}">
            @csrf
            <div class="row">
                <label for="weather_condition">Weather</label>
                <select id="weather_condition" name="weather_condition">
                    <option value="">Any</option>
                    @foreach ($weatherOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                <label for="catch_min">Catch min</label>
                <input type="number" id="catch_min" name="catch_min" min="0">
                <label for="catch_max">Catch max</label>
                <input type="number" id="catch_max" name="catch_max" min="0">
                <label for="gear_issue_condition">Gear</label>
                <input type="text" id="gear_issue_condition" name="gear_issue_condition" placeholder="trap_leak or none">
                <label for="market_price_min">Price min</label>
                <input type="number" id="market_price_min" name="market_price_min" step="0.01">
                <label for="market_price_max">Price max</label>
                <input type="number" id="market_price_max" name="market_price_max" step="0.01">
                <label for="recommendation_text">Recommendation</label>
                <input type="text" id="recommendation_text" name="recommendation_text" required>
                <label for="risk_warning">Risk warning</label>
                <input type="text" id="risk_warning" name="risk_warning">
                <label for="estimated_savings">Savings</label>
                <input type="number" id="estimated_savings" name="estimated_savings" required>
                <label for="priority">Priority</label>
                <input type="number" id="priority" name="priority" value="1" required>
            </div>
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Add rule</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Rules</h2>
        <table>
            <thead>
                <tr><th>#</th><th>Weather</th><th>Catch</th><th>Gear</th><th>Market</th><th>Call</th><th>Risk</th><th>Savings</th><th>Priority</th><th></th></tr>
            </thead>
            <tbody>
                @foreach ($rules as $rule)
                    <tr>
                        <td>{{ $rule->id }}</td>
                        <td>{{ $rule->weatherLabel() }}</td>
                        <td>{{ $rule->catchBand() }}</td>
                        <td>{{ $rule->gearLabel() }}</td>
                        <td>{{ $rule->priceBand() }}</td>
                        <td>{{ $rule->recommendation_text }}</td>
                        <td>{{ $rule->risk_warning }}</td>
                        <td>${{ $rule->estimated_savings }}</td>
                        <td>{{ $rule->priority }}</td>
                        <td>
                            <form class="inline" method="POST" action="{{ route('rules.delete', $rule->id) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="button secondary" onclick="return confirm('Remove rule #{{ $rule->id }}?')">Remove</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
