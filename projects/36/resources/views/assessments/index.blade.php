@extends('layouts.app')

@section('title', 'Assessment history')

@section('content')
    <div class="card">
        <h1>Assessment history</h1>
        @if ($assessments->isEmpty())
            <p class="muted">No saved assessments yet.</p>
        @else
            <table>
                <thead>
                    <tr><th>Saved</th><th>Age</th><th>Savings</th><th>Hours</th><th>Path</th><th>Income estimate</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($assessments as $assessment)
                        <tr>
                            <td>{{ $assessment->created_at->toDateString() }}</td>
                            <td>{{ $assessment->age }}</td>
                            <td>{{ $assessment->savingsDisplay() }}</td>
                            <td>{{ $assessment->available_hours }}</td>
                            <td>{{ $assessment->path?->name }}</td>
                            <td>${{ number_format($assessment->income_estimate) }}/mo</td>
                            <td>
                                <a href="{{ route('plan.show', $assessment) }}">Open</a>
                                ·
                                <a href="{{ route('assessments.export', $assessment) }}">Export JSON</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <h2 style="margin-top: 18px;">Compare paths</h2>
            @foreach ($assessments as $assessment)
                <p><strong>{{ $assessment->created_at->toDateString() }} — {{ $assessment->path?->name }}</strong></p>
                <ul>
                    @foreach ($assessment->scores as $score)
                        <li>{{ $score->path?->name }}: {{ $score->score }} points — {{ $score->why }}</li>
                    @endforeach
                </ul>
            @endforeach
        @endif
        <div class="row" style="margin-top: 14px;">
            <a class="button" href="{{ route('assessments.create') }}">New assessment</a>
        </div>
    </div>
@endsection
