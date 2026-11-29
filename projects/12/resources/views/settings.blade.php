@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h1>Team &amp; account</h1>
        <p class="muted">Signed in as <strong>{{ $user->display_name }}</strong> ({{ $user->email }}) — identity is
            managed by Albert Pass / WorkOS, so there is nothing to change here. Sign out from the header.</p>

        <form method="POST" action="{{ route('settings.team') }}" class="row">
            @csrf
            <label for="name">Team name
                <input type="text" id="name" name="name" value="{{ $team->name }}">
            </label>
            <button type="submit" class="button">Rename team</button>
        </form>
    </div>

    <div class="card">
        <h2>Create a card</h2>
        <form method="POST" action="{{ route('settings.cards') }}" class="row">
            @csrf
            <label for="card_id">Card ID
                <input type="text" id="card_id" name="card_id" value="AGENT-002">
            </label>
            <label for="name-card">Name
                <input type="text" id="name-card" name="name" value="Second agent card">
            </label>
            <label for="monthly_budget">Monthly budget
                <input type="number" id="monthly_budget" name="monthly_budget" value="500" min="0" step="0.01">
            </label>
            <label for="daily_limit">Daily limit
                <input type="number" id="daily_limit" name="daily_limit" value="200" min="0" step="0.01">
            </label>
            <label for="max_amount">Max amount
                <input type="number" id="max_amount" name="max_amount" value="100" min="0" step="0.01">
            </label>
            <button type="submit" class="button">Create card</button>
        </form>
    </div>

    <div class="card">
        <h2>Card limits</h2>
        <p class="muted">Budget, daily limit, and max amount are the numbers the scoring rules read.</p>
        @foreach ($cards as $card)
            <form method="POST" action="{{ route('settings.card', $card->id) }}" class="row" style="margin-top: 12px;">
                @csrf
                <h3 class="mono">{{ $card->card_id }} — {{ $card->name }} ({{ $card->status }})</h3>
                <label for="remaining-{{ $card->id }}">Remaining budget
                    <input type="number" id="remaining-{{ $card->id }}" name="remaining_budget" value="{{ $card->remaining_budget }}" min="0" step="0.01">
                </label>
                <label for="monthly-{{ $card->id }}">Monthly budget
                    <input type="number" id="monthly-{{ $card->id }}" name="monthly_budget" value="{{ $card->monthly_budget }}" min="0" step="0.01">
                </label>
                <label for="daily-{{ $card->id }}">Daily limit
                    <input type="number" id="daily-{{ $card->id }}" name="daily_limit" value="{{ $card->daily_limit }}" min="0" step="0.01">
                </label>
                <label for="max-{{ $card->id }}">Max amount
                    <input type="number" id="max-{{ $card->id }}" name="max_amount" value="{{ $card->max_amount }}" min="0" step="0.01">
                </label>
                <label for="status-{{ $card->id }}">Status
                    <select id="status-{{ $card->id }}" name="status">
                        <option value="active" {{ $card->status === 'active' ? 'selected' : '' }}>active</option>
                        <option value="suspended" {{ $card->status === 'suspended' ? 'selected' : '' }}>suspended</option>
                    </select>
                </label>
                <button type="submit" class="button">Update card</button>
            </form>
        @endforeach
    </div>
@endsection
