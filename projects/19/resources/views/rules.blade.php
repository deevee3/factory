@extends('layouts.app')

@section('title', 'Rules')

@section('content')
    <div class="card">
        <h1>Deliverable rules</h1>
        <p class="muted">Intake classifies every deliverable from these tables. No rule, no human sign-off.</p>
    </div>

    <div class="card">
        <h2>Deliverable type rules</h2>
        <table>
            <thead><tr><th>Keyword</th><th>Deliverable type</th></tr></thead>
            <tbody>
                @foreach ($typeRules as $rule)
                    <tr><td>{{ $rule->keyword }}</td><td>{{ $rule->deliverable_type }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Liability rules</h2>
        <table>
            <thead><tr><th>Risk level</th><th>Human panel</th><th>Liability statement</th><th>On incident</th></tr></thead>
            <tbody>
                @foreach ($liabilityRules as $rule)
                    <tr>
                        <td>{{ $rule->keyword }}</td>
                        <td>{{ $rule->keyword === 'human accountable' ? 'Named reviewer, Accountable' : ($rule->keyword === 'human review' ? 'Named reviewer, Reviewed' : 'No human sign-off') }}</td>
                        <td>{{ $rule->liability_statement }}</td>
                        <td>{{ $rule->incident_behavior }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <p class="muted">A deliverable whose risk level is “AI draft only” has no human sign-off. Sign-off is only possible once Stripe reports a paid deliverable.</p>
    </div>
@endsection
