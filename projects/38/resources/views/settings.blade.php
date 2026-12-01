@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h2>Account</h2>
        <p class="muted">
            WorkOS manages your sign-in and email. The fields below are stored in
            Hangover Ledger's own tables.
        </p>
        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <label for="display_name">Display name</label>
            <input type="text" id="display_name" name="display_name" value="{{ old('display_name', $user->display_name) }}" required>

            <label for="email">Email (managed by WorkOS)</label>
            <input type="email" id="email" value="{{ $user->email }}" readonly>

            <label for="hourly_value">Default hourly value ($, used when a log leaves it blank)</label>
            <input type="number" id="hourly_value" name="hourly_value" min="0" max="1000" step="1" value="{{ old('hourly_value', $user->hourly_value) }}">

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Save settings</button>
            </div>
        </form>
        <p class="muted">
            Plan: {{ ucfirst($user->plan) }} · WorkOS user id: {{ $user->workos_user_id ?: 'not linked' }}
            · Logs: {{ $losses->count() }}
        </p>
    </div>

    <div class="card">
        <h2>Manage logs</h2>
        <p class="muted">Delete a log if it was logged wrong. Its cooldown action is deleted with it.</p>
        @if ($losses->isEmpty())
            <p class="muted">No logs to manage.</p>
        @else
            <table>
                <thead>
                    <tr><th>Date</th><th>Platform</th><th>Loss</th><th>Cost</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($losses as $loss)
                        <tr>
                            <td>{{ $loss->loss_time->format('Y-m-d H:i') }}</td>
                            <td>{{ $loss->platform }}</td>
                            <td class="money">${{ number_format($loss->loss_amount, 2) }}</td>
                            <td class="money">${{ number_format($loss->cost(), 2) }}</td>
                            <td>
                                <form class="inline" method="POST" action="{{ route('logs.delete', $loss->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="button danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
