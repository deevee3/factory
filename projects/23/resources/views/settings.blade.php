@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h2>Household and account</h2>
        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <label for="workspace_name">Workspace name</label>
            <input type="text" id="workspace_name" name="workspace_name" value="{{ old('workspace_name', $workspace->workspace_name) }}" required>

            <label for="parent_name">Parent name</label>
            <input type="text" id="parent_name" name="parent_name" value="{{ old('parent_name', $workspace->parent_name) }}" required>

            <label for="name">Your name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ $user->email }}" readonly>
            <p class="muted">Email is managed by Albert Pass (WorkOS) and cannot be changed here.</p>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Save settings</button>
            </div>
        </form>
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
