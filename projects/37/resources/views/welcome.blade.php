@extends('layouts.app')

@section('content')
    <h1>{{ config('theme.name') }}</h1>
    <p class="muted">{{ config('theme.tagline') }}</p>

    <div class="card">
        <h2>An agent acted. Can you take it back?</h2>
        <p>UndoLedger records every action an agent proposes or performs, keeps the effect it produced, and
            applies the undo rule attached to that action type. Reversible actions can be undone with one click.
            Irreversible ones are blocked, and the reason is written into the audit trail.</p>
        <div class="row" style="margin-top: 16px;">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Go to dashboard</a>
            @else
                <a class="button" href="{{ route('login') }}">Sign in</a>
            @endauth
            <form class="inline" method="POST" action="{{ route('actions.store') }}">
                @csrf
                <input type="hidden" name="action_type" value="draft_email">
                <input type="hidden" name="intent" value="Reply to customer">
                <input type="hidden" name="target" value="customer@example.com">
                <input type="hidden" name="expected_effect" value="Send email">
                <button type="submit" class="button secondary">Start sample action</button>
            </form>
        </div>
        <p class="muted">The sample action is recorded in your workspace and sent to its action detail page.
            If you are not signed in, this button takes you to sign-in first.</p>
    </div>

    <div class="card">
        <h2>Shipped undo rules</h2>
        <table>
            <thead>
                <tr>
                    <th>Action</th>
                    <th>Intent</th>
                    <th>Target</th>
                    <th>Expected effect</th>
                    <th>Undo</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rules as $rule)
                    <tr>
                        <td class="mono">{{ $rule->action_type }}</td>
                        <td>{{ $rule->intent }}</td>
                        <td>{{ $rule->target }}</td>
                        <td>{{ $rule->expected_effect }}</td>
                        <td>
                            <span class="pill {{ $rule->reversible ? 'undone' : 'blocked' }}">
                                {{ $rule->reversible ? 'reversible' : 'irreversible' }}
                            </span>
                            <div class="muted">{{ $rule->undo_behavior }}</div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>What you get</h2>
        <p>Free demo: the action timeline, execute and undo, and the audit trail for your own workspace.</p>
        <p>Team pilot, $99/mo per team: webhook action intake, audit trail CSV export, team rule overrides,
            team members and billing history.</p>
        <p class="muted">Sign-in is Albert Pass (WorkOS AuthKit). Billing is Stripe.</p>
    </div>
@endsection
