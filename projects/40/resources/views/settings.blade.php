@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h2>Account</h2>
        <p>Sign-in: <strong>{{ $user->email }}</strong> through Albert Pass (WorkOS). Email is managed
            in WorkOS and cannot be changed here.</p>
        <p>Plan: <strong>{{ $user->plan }}</strong> · subscription: {{ $user->subscription_status }}
            @if ($user->subscription_expires_at)
                · paid period ends {{ $user->subscription_expires_at->toDateString() }}
            @endif
        </p>
        @if ($user->isStaff())
            <p class="muted">You are on the staff allowlist: the admin review page is open to you.</p>
        @endif

        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <label for="name">Display name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Save changes</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Your data</h2>
        @if ($user->couple)
            <p class="muted">Couple: {{ $user->couple->partner_a_name }} and {{ $user->couple->partner_b_name }}.</p>
        @else
            <p class="muted">No couple profile yet.</p>
        @endif
        <div class="row" style="margin-top: 10px;">
            <a class="button" href="{{ route('billing') }}">Manage billing</a>
            <a class="button secondary" href="{{ route('export.show') }}">Export data</a>
        </div>
    </div>

    <div class="card">
        <h2>Sign out</h2>
        <p class="muted">Signing out ends this browser session and returns you to the landing page.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="button secondary">Sign out</button>
        </form>
    </div>
@endsection
