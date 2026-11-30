@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h1>Account</h1>
        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <label for="name">Display name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>

            <label for="goal">Learning goal</label>
            <input type="text" id="goal" name="goal" value="{{ old('goal', $user->goal) }}" placeholder="Move into data analytics">

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ $user->email }}" readonly>
            <p class="muted">Email is managed by Albert Pass and cannot be changed here.</p>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Save changes</button>
            </div>
        </form>
        <p class="muted">Role: {{ $user->role }} · sprints started: {{ $sprintCount }}</p>
    </div>

    <div class="card">
        <h2>Plan</h2>
        @if ($billing->count())
            @foreach ($billing as $record)
                <p>{{ $record->plan }} — <strong>{{ $record->status }}</strong>
                    @if ($record->current_period_end) · period ends {{ $record->current_period_end->toDateString() }} @endif
                </p>
            @endforeach
            @if ($user->paidAccess())
                <p class="muted">Human review is unlocked.</p>
            @else
                <p class="muted">Review is paused while the plan is not active.</p>
            @endif
        @else
            <p class="muted">No plan yet. Free features still work: build a sprint, track the checklist, submit an artifact.</p>
        @endif
        <div class="row" style="margin-top: 12px;">
            <a class="button secondary" href="{{ route('billing') }}">Manage plan</a>
            <a class="button accent" href="{{ route('settings.export') }}">Download sprint history (CSV)</a>
        </div>
    </div>

    <div class="card">
        <h2>Sign out</h2>
        <p class="muted">Signing out ends this browser session.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="button secondary">Sign out</button>
        </form>
    </div>
@endsection
