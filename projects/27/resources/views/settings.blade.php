@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h1>Settings</h1>
        <p class="muted">Your profile, the WorkOS (Albert Pass) email you signed in with, your plan,
            your credits, and how you want to be notified.</p>

        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ $user->name }}" required>

            <label for="email">Albert Pass email (WorkOS)</label>
            <input type="email" id="email" value="{{ $user->email }}" readonly>

            <label>Notification preferences</label>
            <div class="row">
                <label class="row">
                    <input type="checkbox" name="notify_queued"
                           style="max-width:24px"
                           {{ $user->wantsNotification('queued') ? 'checked' : '' }}>
                    Task queued
                </label>
                <label class="row">
                    <input type="checkbox" name="notify_needs_user"
                           style="max-width:24px"
                           {{ $user->wantsNotification('needs_user') ? 'checked' : '' }}>
                    Agent needs something from me
                </label>
                <label class="row">
                    <input type="checkbox" name="notify_outcome"
                           style="max-width:24px"
                           {{ $user->wantsNotification('outcome') ? 'checked' : '' }}>
                    Outcome ready
                </label>
            </div>

            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Save settings</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Account</h2>
        <p>Role: <span class="badge">{{ $user->role }}</span></p>
        <p>Plan: <span class="badge accent">{{ $user->plan_status }}</span>
            · Credits: <span class="mono">{{ $user->credits }}</span></p>
        @if ($subscription)
            <p class="muted">Stripe subscription: {{ $subscription->stripe_status }}
                @if ($subscription->canceled())
                    (ends {{ $subscription->ends_at?->toDateString() }})
                @endif
            </p>
        @endif
        <div class="row" style="margin-top: 12px;">
            <form class="inline" method="POST" action="{{ route('billing.portal') }}">
                @csrf
                <button type="submit" class="button secondary">Stripe billing portal</button>
            </form>
            <a class="button secondary" href="{{ route('billing') }}">Billing page</a>
        </div>
    </div>

    @if ($user->isAdmin())
        <div class="card">
            <h2>Roles</h2>
            <p class="muted">Only <span class="mono">agent</span> and <span class="mono">admin</span>
                accounts can open the agent desk; only admins can edit rules.</p>
            <table>
                <thead><tr><th>Email</th><th>Role</th><th></th></tr></thead>
                <tbody>
                    @foreach ($staff as $member)
                        <tr>
                            <td>{{ $member->email }}</td>
                            <td class="mono">{{ $member->role }}</td>
                            <td>
                                <form class="inline" method="POST" action="{{ route('settings.role', $member) }}">
                                    @csrf
                                    <select name="role" style="max-width:120px">
                                        @foreach (App\Models\User::ROLES as $role)
                                            <option value="{{ $role }}" {{ $member->role === $role ? 'selected' : '' }}>{{ $role }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="button">Change role</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
