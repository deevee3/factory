@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h2>WorkOS profile</h2>
        <p class="muted">Sign-in is handled by Albert Pass (WorkOS). Email is managed there, not here.</p>
        <p>Name: <strong>{{ $user->name }}</strong></p>
        <p>Email: <strong>{{ $user->email }}</strong></p>
        <p>WorkOS user id: <span class="muted">{{ $user->workos_id }}</span></p>

        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')
            <label for="name">Display name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Save</button>
            </div>
        </form>

        <div class="row">
            <form class="inline" method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="button secondary">Log out</button>
            </form>
            <a class="button secondary" href="{{ route('billing') }}">Billing</a>
        </div>
    </div>

    <div class="card">
        <h2>Billing status</h2>
        <p>Plan: <span class="badge plan">{{ ucfirst($plan) }}</span></p>
        @if ($grants->count())
            <table>
                <tr><th>Plan</th><th>Status</th><th>Next billing date</th></tr>
                @foreach ($grants as $grant)
                    <tr>
                        <td>{{ ucfirst($grant->plan) }}</td>
                        <td>{{ $grant->status }}</td>
                        <td class="muted">{{ $grant->expires_at?->toDateString() ?? '—' }}</td>
                    </tr>
                @endforeach
            </table>
        @else
            <p class="muted">No paid plan on this account yet.</p>
        @endif
    </div>

    <div class="card">
        <h2>Audits</h2>
        @if ($audits->count())
            <ul class="events">
                @foreach ($audits as $audit)
                    <li><a href="{{ route('audits.show', $audit) }}">{{ $audit->name }}</a></li>
                @endforeach
            </ul>
        @else
            <p class="muted">No audits yet.</p>
        @endif
    </div>
@endsection
