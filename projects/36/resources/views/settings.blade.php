@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h1>Account</h1>
        <p class="muted">Signed in with WorkOS (Albert Pass): {{ $user->email }}</p>
        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Save</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Plan access</h2>
        <table>
            <thead><tr><th>Plan</th><th>Status</th><th>Updated</th></tr></thead>
            <tbody>
                @foreach ($access as $row)
                    <tr>
                        <td>{{ config('second_act.plans')[$row->plan_type]['label'] ?? $row->plan_type }}</td>
                        <td>{{ $row->status }}</td>
                        <td>{{ $row->created_at->toDateString() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Database</h2>
        <p class="muted">
            {{ $connection['enabled']
                ? 'Connected to the shared iMac PostgreSQL database (schema '.$connection['schema'].' at '.$connection['host'].'/'.$connection['database'].').'
                : 'SHARED_DB_ENABLED is false, so this app is using the local SQLite file instead of the shared iMac database.' }}
        </p>
        <p class="muted">Driver: {{ $connection['driver'] }} · schema: {{ $connection['schema'] }} · reachable: {{ $connection['reachable'] ? 'yes' : 'no' }}</p>
        <p class="muted">Every app keeps its own schema and its own <code>second_act_</code> table prefix, so one shared Postgres instance is safe.</p>
    </div>

    <div class="card">
        <h2>Export</h2>
        @if ($assessments->isNotEmpty())
            <div class="row">
                <a class="button" href="{{ route('assessments.export', $assessments->first()) }}">
                    Export current plan as JSON
                </a>
            </div>
            <p class="muted">The export includes the assessment, path, matched rule, income estimate,
                checklist, and progress percentage.</p>
        @else
            <p class="muted">Nothing to export yet.</p>
        @endif
    </div>

    <div class="card">
        <h2>Saved assessments</h2>
        @if ($assessments->isEmpty())
            <p class="muted">No saved assessments.</p>
        @else
            <ul>
                @foreach ($assessments as $assessment)
                    <li>
                        <a href="{{ route('assessments.export', $assessment) }}">{{ $assessment->created_at->toDateString() }} — JSON export</a>
                        ({{ $assessment->path?->name }})
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
