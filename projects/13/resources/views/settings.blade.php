@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h1>Account</h1>
        <p class="muted">Your identity comes from WorkOS (Albert Pass). There is no local password.</p>

        <label for="workos_email">WorkOS email</label>
        <input type="email" id="workos_email" value="{{ $user->email }}" readonly>

        <label for="workos_id">WorkOS user id</label>
        <input type="text" id="workos_id" class="mono" value="{{ $user->workos_id }}" readonly>

        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ $user->display_name }}" required>

            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Save profile</button>
            </div>
        </form>

        <p class="muted">
            Role: <span class="badge {{ $profile ? $profile->role : 'user' }}">{{ $profile ? $profile->role : 'user' }}</span>
            · Plan status: <span class="badge {{ $user->planStatus() }}">{{ $user->planStatus() }}</span>
        </p>
    </div>

    <div class="card">
        <h2>Audit history</h2>
        <p>
            <a href="{{ route('audits') }}">Open audit history</a>
            ({{ $audits->count() }} audits)
        </p>
    </div>

    <div class="card">
        <h2>Sign out</h2>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="button secondary">Sign out</button>
        </form>
    </div>
@endsection
