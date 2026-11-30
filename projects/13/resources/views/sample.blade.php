@extends('layouts.app')

@section('title', 'Sample audit')

@section('content')
    <div class="card">
        <h1>Sample audit</h1>
        <p class="muted">The PRD's seed week, scored by the same rules your own audit uses — no account needed.</p>
        <div class="row" style="margin-top: 12px;">
            @auth
                <a class="button" href="{{ route('audit') }}">Start audit</a>
            @else
                <a class="button" href="{{ route('login') }}">Start audit</a>
            @endauth
        </div>
    </div>

    <div class="card">
        <h2>Fake-work score</h2>
        <p class="score">{{ number_format($score, 1) }}%</p>
        <p class="muted">
            {{ $samples->count() }} tasks ·
            real = 0, theater = 1, unclear = 0.5
        </p>
    </div>

    <div class="card">
        <h2>Top patterns</h2>
        <p class="mono">{{ $patterns ? implode(', ', $patterns) : 'No theater patterns found in this week.' }}</p>

        <table>
            <thead>
                <tr><th>Day</th><th>Task</th><th>Category</th><th>Pattern</th><th>Score</th></tr>
            </thead>
            <tbody>
                @foreach ($samples as $sample)
                    <tr>
                        <td class="number">{{ $sample->day }}</td>
                        <td class="task">{{ $sample->task_text }}</td>
                        <td><span class="badge {{ $sample->category }}">{{ $sample->category }}</span></td>
                        <td>{{ $sample->pattern ?? '—' }}</td>
                        <td class="number">{{ $sample->score }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Chosen deliverable</h2>
        <p>
            {{ $patterns
                ? 'The top pattern ('.$patterns[0].') maps to a real deliverable you can build this week.'
                : 'No pattern to map.' }}
        </p>
    </div>
@endsection
