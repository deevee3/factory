@extends('layouts.app')

@section('content')
    <div class="card">
        <h2>One dashboard for your family's caregiving</h2>
        <p>{{ config('theme.tagline') }}</p>
        <p class="muted">Medications, appointments, household tasks, finances, and check-ins —
            in one shared list your whole family can see. Sign in to start your household's care loop.</p>
        <div class="row" style="margin-top: 16px;">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Go to dashboard</a>
            @else
                <a class="button" href="{{ route('login') }}">Sign in</a>
            @endauth
            <a class="button secondary" href="#pricing">See plans</a>
        </div>
    </div>

    <div class="card">
        <h2>What the dashboard does</h2>
        <ul class="care-list">
            <li>Shows what is <strong>overdue</strong>, <strong>due today</strong>, and coming up.</li>
            <li>Picks the next action using the family's own scoring rules.</li>
            <li>Assigns tasks to named helpers so nobody duplicates work.</li>
            <li>Generates a plain-text care summary you can copy and send.</li>
        </ul>
    </div>

    @if ($demo)
        <div class="card">
            <h2>Sample household: {{ $demo->workspace_name }}</h2>
            <p class="muted">A read-only demo seeded with the sample dataset. Nothing here is yours,
                and no care data is stored before you sign in.</p>
            <ul class="care-list">
                @foreach ($demoTasks as $task)
                    <li>
                        <span class="status {{ str_replace(' ', '-', strtolower($task->dueStatus())) }}">{{ $task->dueStatus() }}</span>
                        {{ $task->title }}
                        @if ($task->category)
                            <span class="muted"> — {{ $task->category }}</span>
                        @endif
                        @if ($task->helper)
                            <span class="muted"> — assigned to {{ $task->helper->name }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card" id="pricing">
        <h2>Plans</h2>
        <div class="plans">
            @foreach ($plans as $key => $plan)
                <div class="plan">
                    <strong>{{ $plan['label'] }}</strong> — {{ $plan['price'] }}
                    <p class="muted">{{ $plan['description'] }}</p>
                    @auth
                        <form method="POST" action="{{ route('billing.subscribe') }}">
                            @csrf
                            <input type="hidden" name="plan" value="{{ $key }}">
                            <button type="submit" class="button accent">Subscribe</button>
                        </form>
                    @else
                        <p class="muted">Sign in to subscribe.</p>
                    @endauth
                </div>
            @endforeach
        </div>
        <p class="muted">Free to start: one workspace, up to 5 tasks, the short summary.</p>
    </div>
@endsection
