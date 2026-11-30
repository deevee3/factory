@extends('layouts.app')

@section('title', 'Account settings')

@section('content')
    <div class="card">
        <h2>Account</h2>
        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ $user->email }}" readonly>

            <p class="muted">Email and identity are managed by Albert Pass and cannot be changed here.</p>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Save changes</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>App status</h2>
        <p>{{ $appStatus }}</p>
        <p class="muted">Rooms you can read: {{ $roomCount }}</p>
    </div>

    <div class="card">
        <h2>Database status</h2>
        <p>{{ $databaseStatus }}</p>
        <p class="muted">
            Shared schema: <span class="code">{{ config('factory.schema') }}</span> —
            every Quiet Den table is namespaced <span class="code">den_rooms_</span> inside the shared iMac database.
        </p>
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
