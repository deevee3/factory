@extends('layouts.app')

@section('title', 'Freelancer Hourly Rate Calculator')

@section('content')
    <h1>Freelancer Hourly Rate Calculator</h1>
    <p class="muted">Rate = (project value − expenses − target profit) ÷ estimated hours.</p>

    <div class="card">
        <form method="POST" action="{{ route('calculator.calculate') }}">
            @csrf
            <label for="project_value">Project value</label>
            <input type="number" id="project_value" name="project_value" min="0" step="1"
                   value="{{ $inputs['project_value'] ?? 5000 }}">

            <label for="expenses">Expenses</label>
            <input type="number" id="expenses" name="expenses" min="0" step="1"
                   value="{{ $inputs['expenses'] ?? 300 }}">

            <label for="target_profit">Target profit</label>
            <input type="number" id="target_profit" name="target_profit" min="0" step="1"
                   value="{{ $inputs['target_profit'] ?? 1000 }}">

            <label for="estimated_hours">Estimated hours</label>
            <input type="number" id="estimated_hours" name="estimated_hours" min="1" step="1"
                   value="{{ $inputs['estimated_hours'] ?? 20 }}">

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Calculate</button>
            </div>
        </form>
    </div>

    @if ($hourlyRate !== null)
        <div class="card">
            <h2>Your hourly rate</h2>
            <p class="number">${{ number_format($hourlyRate, 2) }}/hr</p>
            @if ($saved)
                <p class="muted">Saved to your account.</p>
            @else
                <p class="muted">Sign in to save this calculation to your dashboard.</p>
            @endif

            @if ($cta)
                <div class="row" style="margin-top: 14px;">
                    <form class="inline" method="POST" action="{{ route('templates.buy') }}">
                        @csrf
                        <button type="submit" class="button">{{ $cta->cta_text }}</button>
                    </form>
                </div>
            @endif
        </div>
    @elseif ($inputs)
        <div class="card">
            <h2>Check the inputs</h2>
            <p class="mono">Estimated hours must be greater than 0, so there is no hourly rate to show
                and no template offer to make.</p>
        </div>
    @endif
@endsection
