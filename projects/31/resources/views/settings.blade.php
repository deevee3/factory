@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h2>Account</h2>
        <p>{{ $user->name }} · {{ $user->email }}</p>
        <p class="muted">Email is managed by Albert Pass (WorkOS) and cannot be changed here. Plan:
            <strong>{{ ucfirst($user->plan) }}</strong> · pilot: {{ $user->pilot_status ?? 'none' }}.</p>

        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <label for="name">Display name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>

            <label for="weekly_target">Weekly target (plan cap {{ $limits->max_variations }})</label>
            <input type="number" id="weekly_target" name="weekly_target" min="1" max="100" value="{{ old('weekly_target', $user->weekly_target) }}" required>

            <label for="export_format">Export format</label>
            <select id="export_format" name="export_format">
                <option value="csv" {{ $user->export_format === 'csv' ? 'selected' : '' }}>CSV</option>
                <option value="json" {{ $user->export_format === 'json' ? 'selected' : '' }}>JSON</option>
            </select>

            <label for="timezone">Timezone</label>
            <input type="text" id="timezone" name="timezone" value="{{ old('timezone', $user->timezone) }}" required>

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save settings</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Shared database</h2>
        <p class="mono">
            status: {{ $db['enabled'] ? 'CONNECTED' : 'DISCONNECTED' }} ·
            connection: {{ $db['connection'] }} ·
            schema: {{ $db['schema'] }} ·
            host: {{ $db['enabled'] ? $db['host'] : 'local SQLite' }} ·
            database: {{ $db['enabled'] ? $db['database'] : 'database/database.sqlite' }}
        </p>
        <p class="muted">
            Database reachable: {{ $db['reachable'] ? 'yes' : 'no' }}.
            @if (! $db['reachable'])
                {{ $db['error'] }}
            @endif
        </p>
        <div class="row" style="margin-top: 12px;">
            <form method="POST" action="{{ route('settings.db') }}">
                @csrf
                <input type="hidden" name="action" value="{{ $db['enabled'] ? 'disconnect' : 'connect' }}">
                <button type="submit" class="button secondary">
                    {{ $db['enabled'] ? 'Disconnect from shared database' : 'Connect to shared database' }}
                </button>
            </form>
        </div>
        <p class="muted">Disconnecting only changes <code>SHARED_DB_ENABLED</code> in this app's <code>.env</code>.
            No app code, tables, or local files are deleted — reconnect by flipping the same line back.</p>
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
