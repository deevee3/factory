@extends('layouts.app')

@section('title', 'Team')

@section('content')
    <h1>Team workspace</h1>
    <p class="muted">Each team has its own timeline, rules, webhook endpoint and billing plan.</p>

    <div class="card">
        <h2>{{ $team->name }}</h2>
        <p>
            Plan:
            <span class="pill {{ $team->isPaid() ? 'paid' : 'free' }}">
                {{ $team->isPaid() ? 'Team pilot ($99/mo)' : 'Free demo' }}
            </span>
        </p>
        <table>
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Role</th>
                    <th>Linked to WorkOS</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($members as $member)
                    <tr>
                        <td>{{ $member->email }}</td>
                        <td class="mono">{{ $member->role }}</td>
                        <td class="mono">{{ $member->workos_user_id ? 'yes' : 'not signed in yet' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="row" style="margin-top: 14px;">
            <a class="button secondary" href="{{ route('actions.index', ['team' => $team->id]) }}">Timeline</a>
            <a class="button secondary" href="{{ route('webhook.index') }}">Webhook settings</a>
            <a class="button secondary" href="{{ route('settings') }}">Settings</a>
        </div>
    </div>

    @if (count($teams) > 1)
        <div class="card">
            <h2>Your teams</h2>
            <ul>
                @foreach ($teams as $other)
                    <li>
                        <a href="{{ route('actions.index', ['team' => $other->id]) }}">{{ $other->name }}</a>
                        <span class="muted">{{ $other->isPaid() ? 'Team pilot' : 'Free demo' }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <h2>Create a team</h2>
        <form method="POST" action="{{ route('team.create') }}">
            @csrf
            <label for="name">Team name</label>
            <input type="text" id="name" name="name" placeholder="AcmeOps" required>
            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Create team</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Assign a member</h2>
        <p class="muted">Team members are part of the Team pilot plan. The person you add here gets access to
            this team's timeline once they sign in with Albert Pass.</p>
        <form method="POST" action="{{ route('team.addMember') }}">
            @csrf
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="caution@example.com" required>
            <label for="role">Role</label>
            <select id="role" name="role">
                <option value="member">member</option>
                <option value="owner">owner</option>
            </select>
            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Add member</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Webhook endpoint</h2>
        <p class="mono">{{ $webhookUrl }}</p>
        <p class="muted">Agents post actions to this endpoint with the team's webhook token.
            <a href="{{ route('webhook.index') }}">Webhook settings</a>.</p>
    </div>
@endsection
