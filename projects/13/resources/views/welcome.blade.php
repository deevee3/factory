@extends('layouts.app')

@section('title', 'Exit ramp from fake email jobs')

@section('content')
    <div class="card">
        <h1>Half of corporate America knows the job is theater. This is the exit ramp.</h1>
        <p>
            {{ config('theme.name') }} takes the seven tasks you actually did this week, scores how much of
            them were fake work, names the theater pattern behind them, and turns that into one real
            deliverable you can show a manager or a recruiter.
        </p>
        <div class="row" style="margin-top: 14px;">
            @auth
                <a class="button" href="{{ route('audit') }}">Start audit</a>
            @else
                <a class="button" href="{{ route('login') }}">Start audit</a>
            @endauth
            <a class="button secondary" href="{{ route('sample') }}">View sample</a>
        </div>
    </div>

    <div class="card">
        <h2>Sample score from the seed rules</h2>
        <p class="score">{{ number_format($score, 1) }}% of the sample week was fake work</p>
        <p class="muted">
            Score rule: real = 0, theater = 1, unclear = 0.5. Fake-work score = sum of task scores ÷ number of tasks × 100.
            Top patterns: <span class="mono">{{ $patterns ? implode(', ', $patterns) : 'none' }}</span>
        </p>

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
        <h2>How the audit works</h2>
        <ol>
            <li>Log seven tasks from your week and mark each one real, theater, or unclear.</li>
            <li>The keyword rules name the theater pattern behind each task.</li>
            <li>The score and the top patterns turn into an exit plan: one deliverable, one skill, one role.</li>
            <li>Build the artifact, pay for a one-hour review, and get it checked by a person.</li>
        </ol>
    </div>

    <div class="card">
        <h2>Theater pattern → real deliverable</h2>
        <table>
            <thead>
                <tr><th>Keyword in the task</th><th>Pattern</th><th>Replace with</th><th>Skill</th><th>Role to target</th></tr>
            </thead>
            <tbody>
                @foreach ($rules as $rule)
                    <tr>
                        <td class="task">{{ $rule->keyword }}</td>
                        <td>{{ $rule->pattern }}</td>
                        <td>{{ $deliverables->firstWhere('pattern', $rule->pattern)->deliverable ?? 'not mapped yet' }}</td>
                        <td>{{ $deliverables->firstWhere('pattern', $rule->pattern)->skill ?? '—' }}</td>
                        <td>{{ $deliverables->firstWhere('pattern', $rule->pattern)->role ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Prices</h2>
        <p><span class="number">$99</span> — the exit plan: full plan, export, and artifact submission. One-time, no subscription.</p>
        <p><span class="number">$126</span> — a one-hour review of your artifact by a person. One-time.</p>
        <p class="muted">Free: the audit, the score, the pattern list, and a draft exit plan.</p>
    </div>
@endsection
