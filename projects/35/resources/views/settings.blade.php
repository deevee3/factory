@extends('layout')

@section('content')
    <h1>Settings</h1>

    <p class="muted">Sign-in identity (email, WorkOS user) is managed by Albert Pass and cannot be changed here.</p>

    <form action="{{ route('settings.update') }}" method="post" class="form">
        {{ csrf_token() }}

        <label>
            Display name
            <input type="text" name="display_name" value="{{ $user->display_name }}" required>
        </label>

        <label>
            Neighborhood
            <input type="text" name="neighborhood" value="{{ $user->neighborhood }}">
        </label>

        <button type="submit" class="button">Save</button>
    </form>

    <p class="muted">WorkOS user ID: {{ $user->workos_user_id }}</p>
    <p class="muted">Role: {{ $user->role }}</p>
@endsection
