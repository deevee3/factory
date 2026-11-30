@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h1>Settings</h1>
        <p class="muted">Timezone, notification preferences, import limit, and the names of the connected sources.</p>

        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ $user->name }}" required maxlength="255">

            <label for="timezone">Timezone</label>
            <input type="text" id="timezone" name="timezone" value="{{ $profile?->timezone ?? 'UTC' }}" required>

            <label for="notifications">Notifications</label>
            <div class="row">
                <input type="checkbox" name="notifications[]" value="email"
                    {{ in_array('email', $profile?->notification_preferences ?? [], true) ? 'checked' : '' }}> email
                <input type="checkbox" name="notifications[]" value="digest"
                    {{ in_array('digest', $profile?->notification_preferences ?? [], true) ? 'checked' : '' }}> weekly digest
                <input type="checkbox" name="notifications[]" value="reminders"
                    {{ in_array('reminders', $profile?->notification_preferences ?? [], true) ? 'checked' : '' }}> reminder alerts
            </div>

            <label for="import_limit">Import limit</label>
            <input type="number" id="import_limit" name="import_limit"
                   value="{{ $profile?->import_limit ?? 1 }}" min="1" max="100">
            <p class="muted">Free plan is capped at one import. Upgrade to Pro for unlimited imports.</p>

            @if ($sources->count() > 0)
                <h3>Connected sources</h3>
                @foreach ($sources as $source)
                    <label for="source-{{ $source->id }}">{{ $source->source_type }} ({{ $source->file_type }})</label>
                    <input type="text" id="source-{{ $source->id }}" name="sources[{{ $source->id }}]" value="{{ $source->name }}">
                @endforeach
            @endif

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save settings</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Reset demo data</h2>
        <p class="muted">Restores the {{ config('theme.name') }} seed rows (sample meetings, emails, tasks, rules) for your account only.</p>
        <form method="POST" action="{{ route('settings.reset') }}">
            @csrf
            <button type="submit" class="button secondary">Reset demo data</button>
        </form>
    </div>
@endsection
