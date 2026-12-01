@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1>Dashboard</h1>
    <p class="muted">Signed in as {{ $user->email }} — plan: <span class="badge {{ $plan->plan === 'Pilot' ? 'pilot' : 'draft' }}">{{ $plan->plan }} ({{ $plan->status }})</span></p>

    <div class="card">
        <h2>Run checks</h2>
        <p class="muted">Fetches every one of your targets and applies the stored rules, the same run
            the scheduler does every 15 minutes for Pilot accounts.</p>
        <form method="POST" action="{{ route('dashboard.run-checks') }}">
            @csrf
            <button type="submit" class="button">Run checks</button>
        </form>
    </div>

    <div class="card">
        <h2>Active targets</h2>
        @if ($targets->isEmpty())
            <p class="empty">No targets yet. <a href="{{ route('targets.index') }}">Add a target URL</a>.</p>
        @else
            <table>
                <thead>
                    <tr><th>Company</th><th>URL</th><th>Trigger</th><th>Status</th><th>Last check</th></tr>
                </thead>
                <tbody>
                    @foreach ($targets as $target)
                        <tr>
                            <td>{{ $target->company }}</td>
                            <td class="mono">{{ $target->url }}</td>
                            <td>{{ $target->trigger_type }}</td>
                            <td><span class="badge {{ $target->status }}">{{ $target->status }}</span></td>
                            <td class="mono">{{ $target->last_checked_at ? $target->last_checked_at->format('Y-m-d H:i') : 'never' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Latest teardowns</h2>
        @if ($teardowns->isEmpty())
            <p class="empty">No teardowns yet. <a href="{{ route('teardowns.index') }}">Generate one</a> from a triggered check.</p>
        @else
            <table>
                <thead>
                    <tr><th>Issue</th><th>Fix</th><th>Impact</th><th>Generated</th></tr>
                </thead>
                <tbody>
                    @foreach ($teardowns as $teardown)
                        <tr>
                            <td>{{ $teardown->issue }}</td>
                            <td>{{ $teardown->fix }}</td>
                            <td>{{ $teardown->estimated_impact }}</td>
                            <td class="mono">{{ $teardown->generated_at->format('Y-m-d H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Outreach queue</h2>
        @if ($messages->isEmpty())
            <p class="empty">Nothing queued yet.</p>
        @else
            <table>
                <thead>
                    <tr><th>Status</th><th>Message</th><th>Sent</th></tr>
                </thead>
                <tbody>
                    @foreach ($messages as $message)
                        <tr>
                            <td><span class="badge {{ strtolower($message->status) }}">{{ $message->status }}</span></td>
                            <td class="mono">{{ str($message->body)->limit(90) }}</td>
                            <td class="mono">{{ $message->sent_at ? $message->sent_at->format('Y-m-d H:i') : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <p class="muted">SMTP send is {{ $smtpConfigured ? 'configured' : 'not configured — messages stay queued until you mark them sent' }}.</p>
        <div class="row">
            <a class="button secondary" href="{{ route('outreach.index') }}">Open the outreach queue</a>
        </div>
    </div>
@endsection
