@extends('layouts.app')

@section('title', 'Sprint builder')

@section('content')
    <div class="card">
        <h1>Build a sprint</h1>
        <p class="muted">State your goal, your level, and the time you have. The Sprint Generation Rule picks the two-week checklist.</p>

        <form method="POST" action="{{ route('sprints.store') }}">
            @csrf

            <label for="goal">Goal</label>
            <input type="text" id="goal" name="goal" value="{{ old('goal', $previousGoal) }}" required
                   placeholder="Move into data analytics with Python">

            <label for="level">Level</label>
            <select id="level" name="level" required>
                <option value="Beginner" {{ old('level', 'Beginner') === 'Beginner' ? 'selected' : '' }}>Beginner</option>
                <option value="Intermediate" {{ old('level') === 'Intermediate' ? 'selected' : '' }}>Intermediate</option>
            </select>

            <label for="time_hours">Hours per week</label>
            <input type="number" id="time_hours" name="time_hours" value="{{ old('time_hours', 5) }}" min="1" max="40" required>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Create the sprint</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>The Sprint Generation Rule</h2>
        <table>
            <tr><th>Goal category</th><th>Level</th><th>Time</th><th>Checkpoint</th></tr>
            @foreach ($rules as $rule)
                <tr>
                    <td>{{ $rule->goal_category }}</td>
                    <td>{{ $rule->level }}</td>
                    <td>{{ $rule->time_hours }} hrs/week</td>
                    <td>{{ $rule->checkpoint }}</td>
                </tr>
            @endforeach
        </table>
        <p class="muted">If your goal matches no keywords in the map, the app uses the Data Analytics fallback rule and tells you.</p>
    </div>
@endsection
