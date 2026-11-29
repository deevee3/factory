@extends('layouts.app')

@section('title', 'Sample rules')

@section('content')
    <div class="card">
        <h1>Sample rules</h1>
        <p class="muted">The public rule set every new team is seeded with, read from
            <code>spendgate_rules</code>, <code>spendgate_keywords</code>, and
            <code>spendgate_merchant_categories</code>.</p>
    </div>

    <div class="card">
        <h2>Scoring table</h2>
        <table>
            <thead><tr><th>Condition</th><th>Score</th><th>Action</th><th>Status</th></tr></thead>
            <tbody>
                @foreach ($rules as $rule)
                    <tr>
                        <td>{{ $rule->condition_type }}@if ($rule->condition_value) ({{ $rule->condition_value }})@endif</td>
                        <td class="number">+{{ $rule->score }}</td>
                        <td>{{ $rule->action }}</td>
                        <td>{{ $rule->enabled ? 'enabled' : 'disabled' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Fraud keyword map</h2>
        <p class="ledger">{{ $keywords->where('type', 'fraud')->pluck('keyword')->join(', ') }}</p>
        <p class="muted">A merchant name containing any of these keywords adds 40 to the score.</p>
    </div>

    <div class="card">
        <h2>Merchant categories</h2>
        <table>
            <thead><tr><th>Category</th><th>Status</th></tr></thead>
            <tbody>
                @foreach ($categories as $category)
                    <tr>
                        <td>{{ $category->name }}</td>
                        <td><span class="badge {{ $category->status === 'allowed' ? 'approve' : 'deny' }}">{{ $category->status }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Decision rule</h2>
        <ol>
            <li>Amount over the remaining budget → deny.</li>
            <li>Score 80 or higher → deny and raise a fraud flag.</li>
            <li>Score 40 to 79 → limit to min(remaining budget, daily limit, max amount).</li>
            <li>Score under 40 → approve.</li>
        </ol>
        <p class="muted">Sign in to edit your own copy of these rules.</p>
    </div>
@endsection
