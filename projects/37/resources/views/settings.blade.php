@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <h1>Settings</h1>
    <p class="muted">Account, team, members, undo rule overrides and the billing plan.</p>

    <div class="card">
        <h2>Account</h2>
        <p>{{ $user->email }} · WorkOS id <span class="mono">{{ $user->id }}</span></p>
        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            <label for="name">Display name</label>
            <input type="text" id="name" name="name" value="{{ $user->name }}" required>
            <label for="team_name">Team name</label>
            <input type="text" id="team_name" name="team_name" value="{{ $team->name }}" required>
            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save settings</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Team plan</h2>
        <p>
            <span class="pill {{ $team->isPaid() ? 'paid' : 'free' }}">
                {{ $team->isPaid() ? 'Team pilot ($99/mo)' : 'Free demo' }}
            </span>
        </p>
        <table>
            <thead>
                <tr>
                    <th>Plan</th>
                    <th>Status</th>
                    <th>Started</th>
                    <th>Stripe price</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($billingPlans as $plan)
                    <tr>
                        <td>{{ $plan->plan_name }}</td>
                        <td class="mono">{{ $plan->status }}</td>
                        <td class="mono">{{ $plan->started_at ? $plan->started_at->format('Y-m-d') : '—' }}</td>
                        <td class="mono">{{ $plan->stripe_price_id ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('billing') }}">Billing</a>
        </div>
    </div>

    <div class="card">
        <h2>Undo rule overrides for {{ $team->name }}</h2>
        <p class="muted">Overrides change how Undo behaves for this team's actions. They are part of the
            Team pilot plan. Undo is never silent: every blocked undo is recorded with its reason.</p>
        <table>
            <thead>
                <tr>
                    <th>Action type</th>
                    <th>Reversible</th>
                    <th>Undo behavior</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($overrides as $override)
                    <tr>
                        <td class="mono">{{ $override->action_type }}</td>
                        <td>{{ $override->reversible ? 'yes' : 'no' }}</td>
                        <td>{{ $override->undo_behavior }}</td>
                        <td>
                            <form class="inline" method="POST" action="{{ route('settings.override.remove', $override->id) }}">
                                @csrf
                                <button type="submit" class="button danger"
                                        onclick="return confirm('Remove the override for {{ $override->action_type }}?')">Remove</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">No overrides. Shipped rules apply.</td></tr>
                @endforelse
            </tbody>
        </table>

        <form method="POST" action="{{ route('settings.override.add') }}">
            @csrf
            <label for="action_type">Action type</label>
            <select id="action_type" name="action_type">
                @foreach ($rules as $rule)
                    <option value="{{ $rule->action_type }}">{{ $rule->action_type }}</option>
                @endforeach
            </select>
            <label for="reversible">Reversible</label>
            <select id="reversible" name="reversible">
                <option value="yes">yes</option>
                <option value="no">no</option>
            </select>
            <label for="undo_behavior">Undo behavior</label>
            <input type="text" id="undo_behavior" name="undo_behavior"
                   value="Undo removes the mock effect and records the undo in the audit trail." required>
            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save override</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Shipped rules</h2>
        <table>
            <thead>
                <tr>
                    <th>Action type</th>
                    <th>Default undo</th>
                    <th>Behavior</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rules as $rule)
                    <tr>
                        <td class="mono">{{ $rule->action_type }}</td>
                        <td>{{ $rule->reversible ? 'reversible' : 'irreversible' }}</td>
                        <td class="muted">{{ $rule->undo_behavior }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
