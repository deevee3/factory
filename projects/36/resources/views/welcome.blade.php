@extends('layouts.app')

@section('title', 'Second act after 65')

@section('content')
    <div class="card">
        <h1>Second Act Engine</h1>
        <p>Retirement at 65 is broken for a lot of people. Some cannot afford it.
           Others expect to live to 95 and do not want 30 years of passive waiting.
           Second Act Engine helps adults aged 45-70 design a second act: income,
           purpose, and contribution after 65.</p>
        <p class="muted">{{ config('theme.tagline') }}</p>
        <div class="row" style="margin-top: 16px;">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Go to dashboard</a>
            @else
                <a class="button" href="{{ route('login') }}">Sign in</a>
            @endauth
            <a class="button secondary" href="{{ route('billing') }}">See plans &amp; pricing</a>
        </div>
    </div>

    <div class="card">
        <h2>How it works</h2>
        <ol>
            <li><strong>Assess.</strong> Ten questions about age, health, savings, skills,
                desired work, retirement age, available hours, income need, social need, and risk.</li>
            <li><strong>Plan.</strong> A rule engine stored in the shared database picks one of
                three paths and shows which rule matched and why.</li>
            <li><strong>Act.</strong> Pick the path and work a 30-day starter checklist: one skill,
                one income experiment, one social connection, one health habit.</li>
        </ol>
    </div>

    <div class="card">
        <h2>Sample plan (no sign-in needed)</h2>
        <table>
            <thead>
                <tr><th>Name</th><th>Age</th><th>Savings</th><th>Health</th><th>Hours</th><th>Path</th><th>Rough income</th></tr>
            </thead>
            <tbody>
                @foreach ($samples as $sample)
                    <tr>
                        <td>{{ $sample->label }}</td>
                        <td>{{ $sample->age }}</td>
                        <td>{{ $sample->savingsDisplay() }}</td>
                        <td>{{ $sample->health_band }}/10</td>
                        <td>{{ $sample->available_hours }} hrs</td>
                        <td>{{ $sample->path?->name }}</td>
                        <td>${{ number_format($sample->income_estimate) }}/mo (estimate)</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="muted">Sample rows are seeded in the shared database, not hard-coded in the page.</p>
    </div>

    <div class="card">
        <h2>The three paths and the rules behind them</h2>
        <table>
            <thead><tr><th>Path</th><th>What it is</th><th>Income formula</th></tr></thead>
            <tbody>
                @foreach ($paths as $path)
                    <tr>
                        <td>{{ $path->name }}</td>
                        <td>{{ $path->description }}</td>
                        <td>
                            @foreach ($estimates as $estimate)
                                @if ($estimate->path_id === $path->id)
                                    {{ $estimate->formula_label }} — e.g. {{ $estimate->example_estimate }}
                                @endif
                            @endforeach
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="muted">Rules, keywords, and formulas are stored in <code>second_act_rules</code>,
            <code>second_act_keywords</code>, and <code>second_act_income_estimates</code>
            and evaluated in priority order.</p>
    </div>

    <div class="card">
        <h2>Plans</h2>
        @foreach ($plans as $plan)
            <p>
                <strong>{{ $plan['label'] }}</strong>
                — {{ $plan['price'] === 0 ? 'free' : '$'.$plan['price'].' '.$plan['cadence'] }}:
                {{ $plan['summary'] }}
            </p>
        @endforeach
        <p class="muted">No investment, legal, or medical advice. Every income figure is an estimate.</p>
    </div>
@endsection
