@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h1>Your calls</h1>
        <p class="muted">{{ $user->name }} — {{ $user->email }}</p>
        <p>
            <span class="badge">{{ $user->credits }} call credit{{ $user->credits === 1 ? '' : 's' }}</span>
            <span class="badge accent">{{ $user->plan_status }}</span>
        </p>
        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('tasks.create') }}">New task</a>
            <a class="button secondary" href="{{ route('billing') }}">Billing</a>
        </div>
    </div>

    <div class="card">
        <h2>Tasks</h2>
        @if ($tasks->isEmpty())
            <p class="muted">No tasks yet. Create one and an agent will take the call.</p>
        @else
            <table>
                <thead>
                    <tr><th>Task</th><th>Provider</th><th>Status</th><th>Expected hold</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($tasks as $task)
                        <tr>
                            <td>
                                <a href="{{ route('tasks.show', $task) }}">{{ $task->title }}</a>
                                <span class="mono"> #{{ $task->id }}</span>
                            </td>
                            <td>{{ $task->provider }}</td>
                            <td><span class="badge {{ $task->status === 'completed' ? 'success' : '' }}">{{ $task->status }}</span></td>
                            <td class="mono">{{ $task->expectedHoldSeconds() ? $task->expectedHoldSeconds().'s' : '—' }}</td>
                            <td>
                                @if ($task->status === 'draft')
                                    <form class="inline" method="POST" action="{{ route('tasks.submit', $task) }}">
                                        @csrf
                                        <button type="submit" class="button accent">Submit</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Paid tasks with outcomes</h2>
        @if ($completed->isEmpty())
            <p class="muted">Nothing completed yet. Outcomes appear here after an agent makes the call.</p>
        @else
            <ul>
                @foreach ($completed as $task)
                    <li>
                        <a href="{{ route('tasks.show', $task) }}">{{ $task->title }}</a>
                        — {{ $task->outcome ?? 'Outcome recorded' }}
                        <span class="mono">({{ $task->transcripts->count() }} transcript lines)</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card">
        <h2>Subscription</h2>
        @if ($subscription)
            <p>Status: <strong>{{ $subscription->stripe_status }}</strong></p>
            @if ($subscription->canceled())
                <p class="muted">Cancelled — access continues until {{ $subscription->ends_at?->toDateString() }}.</p>
            @else
                <p class="muted">Active — renews automatically.</p>
            @endif
        @else
            <p class="muted">No Stripe subscription on this account. Pay per call or subscribe on the billing page.</p>
        @endif
        <p><a href="{{ route('outcomes') }}">Outcome inbox</a></p>
    </div>
@endsection
