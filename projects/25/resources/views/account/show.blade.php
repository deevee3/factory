@extends('layouts.app')

@section('title', 'Account settings')

@section('content')
    <div class="card">
        <h1>Your account</h1>
        <p class="muted">
            Role: {{ $user->role }} ·
            Organization: {{ $org?->name ?? 'none yet' }} ·
            Provider: WorkOS (Albert Pass), no local password.
        </p>
        <form method="POST" action="{{ route('account.update') }}">
            @csrf
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ $user->name }}" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ $user->email }}" required>

            <label for="notification_preferences">Notification preferences</label>
            <input type="checkbox" id="notification_preferences" name="notification_preferences"
                   value="1" {{ $user->notification_preferences ? 'checked' : '' }}>

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save account</button>
            </div>
        </form>
        <p class="muted">
            Your role is set by an organization admin in Settings. If you need access changed,
            ask your org admin.
        </p>
    </div>
@endsection
