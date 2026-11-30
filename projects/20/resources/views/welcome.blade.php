@extends('layouts.app')

@section('content')
    <div class="card">
        <h1>{{ config('theme.name') }}</h1>
        <p>{{ config('theme.tagline') }}</p>
        <p class="muted">A four-year degree is too slow for how fast the tools move. SprintLoop turns a goal into a two-week sprint with a checklist, a real artifact, and a human review at the end.</p>
        <div class="row" style="margin-top: 16px;">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Go to dashboard</a>
                <a class="button secondary" href="{{ route('sprints.create') }}">Build a sprint</a>
            @else
                <a class="button" href="{{ route('login') }}">Start a sprint</a>
            @endauth
        </div>
    </div>

    @if ($dbError)
        <div class="flash error">{{ $dbError }}</div>
    @endif

    @if ($sample)
        <div class="card">
            <h2>Sample sprint: {{ $sample->goal_category }} ({{ $sample->level }}, {{ $sample->time_hours }} hrs/week)</h2>
            <p class="muted">This is the rule the app applies when you tell it your goal. Checkpoint: {{ $sample->checkpoint }}</p>
            <ol>
                @foreach ($sample->tasks_json as $task)
                    <li>{{ $task }}</li>
                @endforeach
            </ol>
        </div>
    @endif

    <div class="card">
        <h2>Plans</h2>
        @foreach ($plans as $plan)
            <p><strong>{{ $plan['name'] }}</strong> — {{ $plan['label'] }}. {{ $plan['summary'] }}</p>
        @endforeach
        <p class="muted">Sprint creation, checklist tracking, artifact submission, and self-check are free. Human review is for paid plans.</p>
    </div>

    <div class="card">
        <h2>How the loop works</h2>
        <p>1. Tell us your goal, level, and hours per week. 2. The app matches the Sprint Generation Rule and builds your checklist. 3. Work the checklist, submit the artifact, mark the checkpoint. 4. A reviewer gives feedback and the next sprint goal.</p>
    </div>
@endsection
