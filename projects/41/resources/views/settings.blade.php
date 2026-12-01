@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h2>Account</h2>
        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <label for="name">Display name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ $user->email }}" readonly>
            <p class="muted">Email is managed by Albert Pass WorkOS and cannot be changed here.</p>

            <p class="muted">Signed in since {{ $user->created_at->toDateString() }}.</p>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Save changes</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Connected expenses</h2>
        <p class="muted"><span class="number">{{ $expenseCount }}</span> active expenses tracked in this account.</p>
        @foreach ($expenses as $expense)
            <p class="number">
                {{ $expense->expense_name }} — ${{ number_format($expense->monthly_cost, 0) }}/month,
                {{ $expense->equity_share }}% equity share
            </p>
        @endforeach
        <p><a href="{{ route('expenses') }}">Manage expenses</a></p>
    </div>

    <div class="card">
        <h2>Billing status</h2>
        <p>
            {{ $user->isPaid() ? 'Paid — the Ownership Plan is unlocked.' : 'Free — basic tracker only.' }}
        </p>
        <p class="muted">Plan price: ${{ number_format(config('factory.ownership_plan.amount_cents') / 100, 0) }}
            ({{ config('factory.ownership_plan.name') }}, one-time).</p>
        <p><a href="{{ route('billing') }}">Billing</a></p>
    </div>

    <div class="card">
        <h2>Database connection</h2>
        <p class="muted">
            {{ $sharedDbEnabled
                ? 'Connected to the shared iMac Postgres, schema '.$schema.'.'
                : 'Disconnected from the shared database — running on local SQLite.' }}
            The app stays deployed either way: switching <code>SHARED_DB_ENABLED</code> and
            <code>DATABASE_URL</code> in <code>.env</code> is all it takes to disconnect.
        </p>
        <p><a href="{{ route('dashboard') }}">Back to dashboard</a></p>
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
