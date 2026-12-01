@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h2>Account and session preferences</h2>
        <p class="muted">Signed in through Albert Pass. Member since {{ $user->created_at->toDateString() }}. Email is managed by Albert Pass and cannot be changed here.</p>
        <p class="muted">The preferences below apply to every session you start from the dashboard.</p>

        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <label for="name">Display name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>

            <label for="email">Email</label>
            <input type="email" id="email" value="{{ $user->email }}" readonly>

            <label for="default_content_type_id">Default content type</label>
            <select id="default_content_type_id" name="default_content_type_id">
                <option value="">No preference</option>
                @foreach ($contentTypes as $type)
                    <option value="{{ $type->id }}" @if ($preferences->default_content_type_id === $type->id) selected @endif>
                        {{ $type->name }} ({{ $type->default_duration_minutes }} min)
                    </option>
                @endforeach
            </select>

            <label for="default_duration_minutes">Default length in minutes (blank uses the content type default)</label>
            <input type="number" id="default_duration_minutes" name="default_duration_minutes" min="1" max="240"
                   value="{{ old('default_duration_minutes', $preferences->default_duration_minutes) }}">

            <label for="distraction_label_1">First distraction button label</label>
            <input type="text" id="distraction_label_1" name="distraction_label_1" maxlength="60"
                   value="{{ old('distraction_label_1', $preferences->labelOne()) }}" required>

            <label for="distraction_label_2">Second distraction button label</label>
            <input type="text" id="distraction_label_2" name="distraction_label_2" maxlength="60"
                   value="{{ old('distraction_label_2', $preferences->labelTwo()) }}" required>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Save settings</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Sign out</h2>
        <p class="muted">Signing out ends this browser session. Your sessions and settings stay in the shared database.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="button secondary">Sign out</button>
        </form>
    </div>
@endsection
