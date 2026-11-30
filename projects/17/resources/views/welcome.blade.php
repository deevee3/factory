@extends('layouts.app')

@section('content')
    <div class="card">
        <h2>{{ config('theme.name') }}</h2>
        @if (config('theme.tagline'))
            <p>{{ config('theme.tagline') }}</p>
        @endif
        <p>
            AI assistants get personal very fast. WarmSignal runs a transparency audit: it shows the
            one personal detail an assistant used, explains why, and gives the user a one-click way to
            remove it. There is no hidden personalisation engine here — the rules are written by you,
            and every use is recorded.
        </p>
        <div class="row" style="margin-top: 16px;">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Start audit</a>
            @else
                <a class="button" href="{{ route('login') }}">Start audit</a>
            @endauth
        </div>
    </div>

    @if ($sample)
        <div class="card">
            <h2>Sample audit — {{ $sample->name }}</h2>
            <p class="muted">Read-only preview from the pattern spec. Sign in to create your own audit and run the controls.</p>

            @if ($task = $sample->latestTask())
                <p>Sample task: <strong>{{ $task->task_text }}</strong></p>
            @endif

            @foreach ($sample->rules as $rule)
                <p class="trace">if task contains "{{ $rule->keyword }}" → use detail "{{ $rule->detail }}"</p>
            @endforeach

            @foreach ($sample->details as $detail)
                <p>
                    Detail in use: <span class="badge {{ $detail->active ? 'active' : 'removed' }}">{{ $detail->detail }}</span>
                    <span class="muted">{{ $detail->active ? 'active' : 'removed by Forget this' }}</span>
                </p>
            @endforeach

            <p class="row" style="margin-top: 12px;">
                <a class="button secondary" href="{{ route('login') }}">See how the audit works</a>
            </p>
        </div>
    @endif
@endsection
