@extends('layouts.app')

@section('title', 'Audit')

@section('content')
    @if (! $audit)
        <div class="card">
            <h1>Start a 7-day audit</h1>
            <p class="muted">Log the tasks you actually did this week. Each one is scored real, theater, or unclear.</p>
            <form method="POST" action="{{ route('audit.store') }}">
                @csrf
                <label for="week_start">Week starting</label>
                <input type="date" id="week_start" name="week_start" value="{{ now()->format('Y-m-d') }}">
                <div class="row" style="margin-top: 12px;">
                    <button type="submit" class="button">Start audit</button>
                </div>
            </form>
        </div>
    @else
        <div class="card">
            <h1>Audit — week of {{ $audit->week_start ? $audit->week_start->format('M j, Y') : 'this week' }}</h1>
            <p>Status: <span class="badge {{ $audit->status }}">{{ $audit->status }}</span></p>
            @if ($audit->fake_work_score !== null)
                <p class="score">{{ number_format($audit->fake_work_score, 1) }}% fake work</p>
                <p class="muted mono">Top patterns: {{ implode(', ', $audit->topPatterns()) ?: 'none' }}</p>
            @endif

            <div class="row" style="margin-top: 14px;">
                <form method="POST" action="{{ route('audit.save', $audit) }}">
                    @csrf
                    <button type="submit" class="button secondary">Save audit</button>
                </form>
                <form method="POST" action="{{ route('audit.export', $audit) }}">
                    @csrf
                    <button type="submit" class="button">Export → exit plan</button>
                </form>
            </div>
        </div>

        <div class="card">
            <h2>Add a task</h2>
            <form method="POST" action="{{ route('audit.tasks.add', $audit) }}">
                @csrf
                <label for="day">Day (1-7)</label>
                <input type="number" id="day" name="day" min="1" max="7" value="{{ min($audit->tasks->count() + 1, 7) }}">

                <label for="task_text">What did you actually do?</label>
                <input type="text" id="task_text" name="task_text" placeholder="Status update for the Q3 dashboard" required>

                <label for="category">Category</label>
                <select id="category" name="category" required>
                    <option value="real">real</option>
                    <option value="theater">theater</option>
                    <option value="unclear">unclear</option>
                </select>

                <div class="row" style="margin-top: 12px;">
                    <button type="submit" class="button">Add task</button>
                </div>
            </form>
        </div>

        <div class="card">
            <h2>Task table</h2>
            <table>
                <thead>
                    <tr><th>Day</th><th>Task</th><th>Category</th><th>Pattern</th><th>Score</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($audit->tasks as $task)
                        <tr>
                            <td class="number">{{ $task->day }}</td>
                            <td class="task">{{ $task->task_text }}</td>
                            <td><span class="badge {{ $task->category }}">{{ $task->category }}</span></td>
                            <td>{{ $task->pattern ?? '—' }}</td>
                            <td class="number">{{ $task->score }}</td>
                            <td>
                                <form method="POST" action="{{ route('audit.tasks.delete', [$audit, $task]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="button secondary">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="muted">No tasks logged yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <p class="muted">Score rule: real = 0, theater = 1, unclear = 0.5. Fake-work score = task score sum ÷ task count × 100.</p>
        </div>
    @endif
@endsection
