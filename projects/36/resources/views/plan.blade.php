@extends('layouts.app')

@section('title', 'Your plan')

@section('content')
    <div class="card">
        <h1>Plan: {{ $assessment->path?->name }}</h1>
        <p class="muted">Saved {{ $assessment->created_at->toDateString() }} ·
            age {{ $assessment->age }} · {{ $assessment->savingsDisplay() }} savings ·
            health {{ $assessment->health_band }}/10 · {{ $assessment->available_hours }} hrs/week ·
            needs ${{ number_format($assessment->income_need) }}/month</p>
        <p>{{ $assessment->path?->description }}</p>
        <p><span class="tag">Rule that matched: {{ $assessment->matched_rule_label }}</span></p>
        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('checklist') }}">Start checklist</a>
            <a class="button secondary" href="{{ route('assessments.export', $assessment) }}">Save plan (export JSON)</a>
            <a class="button secondary" href="{{ route('reviews') }}">Request human review</a>
        </div>
    </div>

    <div class="card">
        <h2>Income math</h2>
        <p class="estimate">${{ number_format($assessment->income_estimate) }} per month — rough estimate</p>
        <p class="muted">{{ $estimate->formula_label }}</p>
        <p class="muted">{{ $estimate->formula['assumptions'] ?? 'Estimate based on the hours you reported.' }}</p>
        <p class="muted">Example: {{ $estimate->example_estimate }}. Income figures are estimates, not
            promises, and this is not investment, legal, or medical advice.</p>
    </div>

    <div class="card">
        <h2>Scoring detail</h2>
        @if ($paid)
            <table>
                <thead><tr><th>Path</th><th>Score</th><th>Why</th></tr></thead>
                <tbody>
                    @foreach ($scores as $score)
                        <tr>
                            <td>{{ $score['path'] }}</td>
                            <td>{{ $score['score'] }}</td>
                            <td>{{ $score['why'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="muted">Your path is set. Alternative path scores and why they scored lower are part
                of the paid plan — <a href="{{ route('billing') }}">unlock the Full Plan ($99 one-time)</a>.</p>
        @endif
    </div>
@endsection
