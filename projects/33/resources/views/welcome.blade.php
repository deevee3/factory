@extends('layouts.app')

@section('content')
    <h1>{{ config('theme.name') }}</h1>
    <p class="muted">{{ config('theme.tagline') }}</p>

    <div class="card">
        <h2>Ranked tools for a freelancer pricing a job</h2>
        <p class="muted">Every tool is ranked by search intent, conversion potential, and how
            easy it is to build. Release 1 ships one niche: freelance web developers.</p>
        <table>
            <thead>
                <tr>
                    <th>Tool</th>
                    <th>Intent</th>
                    <th>Conversion</th>
                    <th>Ease</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tools as $tool)
                    <tr>
                        <td>
                            @if ($tool->targetUrl())
                                <a href="{{ $tool->targetUrl() }}">{{ $tool->name }}</a>
                            @else
                                {{ $tool->name }} <span class="badge locked">Planned</span>
                            @endif
                        </td>
                        <td class="number">{{ $tool->intent_score }}</td>
                        <td class="number">{{ $tool->conversion_score }}</td>
                        <td class="number">{{ $tool->ease_score }}</td>
                        <td class="number score">{{ $tool->total_score }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Freelancer Hourly Rate Calculator</h2>
        <p class="muted">Enter the job, get the hourly rate. No account needed to run it.</p>
        <form method="POST" action="{{ route('calculator.calculate') }}">
            @csrf
            <label for="project_value">Project value</label>
            <input type="number" id="project_value" name="project_value" value="5000" min="0" step="1">
            <label for="expenses">Expenses</label>
            <input type="number" id="expenses" name="expenses" value="300" min="0" step="1">
            <label for="target_profit">Target profit</label>
            <input type="number" id="target_profit" name="target_profit" value="1000" min="0" step="1">
            <label for="estimated_hours">Estimated hours</label>
            <input type="number" id="estimated_hours" name="estimated_hours" value="20" min="1" step="1">
            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Calculate</button>
            </div>
        </form>
        @if ($cta)
            <p class="mono">{{ $cta->cta_text }}</p>
        @endif
    </div>

    <div class="card">
        <h2>What you get</h2>
        <p><span class="number">$19</span> — the Freelancer Pricing Template (proposal + rate worksheet),
            unlocked after you run the calculator.</p>
        <p><span class="number">$126</span> — a one-hour rate review, booked from the open slots.</p>
        <div class="row" style="margin-top: 14px;">
            @auth
                <form class="inline" method="POST" action="{{ route('templates.buy') }}">
                    @csrf
                    <button type="submit" class="button">Buy template</button>
                </form>
                <a class="button secondary" href="{{ route('dashboard') }}">Open dashboard</a>
            @else
                <a class="button" href="{{ route('login') }}">Sign in</a>
                <a class="button secondary" href="{{ route('login') }}">Buy template</a>
            @endauth
        </div>
    </div>
@endsection
