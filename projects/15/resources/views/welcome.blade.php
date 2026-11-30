@extends('layouts.app')

@section('title', 'Proactive background assistant')

@section('content')
    <div class="card">
        <h1>{{ config('theme.name') }}</h1>
        <p>{{ config('theme.tagline') }}</p>
        <p>
            Afterthought reads the calendar, inbox, and task lists you import, scores what
            needs attention, and puts the next action in front of you. There is no chat box
            and no prompt to type — the assistant works in the background and shows you what
            it noticed.
        </p>
        <div class="row" style="margin-top: 16px;">
            <a class="button" href="{{ route('login') }}">Sign in</a>
        </div>
    </div>

    <div class="card">
        <h2>How it works</h2>
        <ol>
            <li>Sign in with Albert Pass (WorkOS) — one account for every factory app.</li>
            <li>Import a calendar (ICS or CSV), an inbox export (CSV or JSON), or a task list (CSV or JSON).</li>
            <li>Rules scan the stored rows for signals: an overdue invoice, a meeting in the next two hours, a reply someone is waiting on.</li>
            <li>You accept, edit, ignore, or snooze the suggestion. The app writes the action and the log entry.</li>
            <li>Scheduled runs re-check your rows and create reminders for what you accepted.</li>
        </ol>
    </div>

    <div class="card">
        <h2>Preview from the sample data</h2>
        <p class="muted">Read-only preview. Nothing here is interactive — sign in to work with your own rows.</p>

        <table>
            <thead>
                <tr>
                    <th>Signal</th>
                    <th>Score</th>
                    <th>Suggestion</th>
                    <th>After accept</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($previewRules as $rule)
                    <tr>
                        <td>{{ $rule->name }}</td>
                        <td class="number">{{ $rule->score }}</td>
                        <td>{{ $rule->suggestion }}</td>
                        <td>{{ $rule->status_after_accept }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h3>Sample meetings</h3>
        <ul>
            @foreach ($previewEvents as $event)
                <li class="mono">{{ $event->title }} — {{ $event->start_at->format('H:i') }} ({{ $event->status }})</li>
            @endforeach
        </ul>

        <h3>Sample unread emails</h3>
        <ul>
            @foreach ($previewMessages as $message)
                <li class="mono">{{ $message->sender }}: {{ $message->subject }}</li>
            @endforeach
        </ul>
    </div>

    <div class="card">
        <h2>Plans</h2>
        <p><strong>Free</strong> — one import, manual rule runs, suggestions, tasks, and reminders views.</p>
        <p><strong>Pro — $20/mo</strong> — unlimited imports, scheduled rule runs, exports, activity export, and reminder actions for accepted suggestions.</p>
    </div>
@endsection
