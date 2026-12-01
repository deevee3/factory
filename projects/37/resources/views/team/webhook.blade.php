@extends('layouts.app')

@section('title', 'Webhook settings')

@section('content')
    <h1>Webhook settings — {{ $team->name }}</h1>
    <p class="muted">The webhook endpoint accepts actions from agents on behalf of this team. Each team has
        its own token. Tokens can be revoked, and a revoked token is rejected immediately.</p>

    <div class="card">
        <h2>Endpoint</h2>
        <p class="mono">POST {{ $webhookUrl }}</p>
        <p class="muted">Send <span class="mono">action_type</span>, <span class="mono">intent</span>,
            <span class="mono">target</span> and <span class="mono">expected_effect</span>, plus the token either as
            <span class="mono">Authorization: Bearer &lt;token&gt;</span> or in the body.</p>
        <p class="mono">curl -X POST {{ $webhookUrl }} \
            -H "Content-Type: application/json" \
            -H "Authorization: Bearer &lt;token&gt;" \
            -d '{"action_type":"draft_email","intent":"Reply to customer","target":"customer@example.com","expected_effect":"Send email"}'</p>
    </div>

    <div class="card">
        <h2>Token</h2>
        @if ($tokens === [])
            <p class="muted">No webhook token for this team yet. Generate one below.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Token</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tokens as $token)
                        <tr>
                            <td class="mono">{{ $token->token }}</td>
                            <td class="mono">{{ $token->status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="row" style="margin-top: 14px;">
            <form class="inline" method="POST" action="{{ route('webhook.token.generate') }}">
                @csrf
                <button type="submit" class="button">Generate token</button>
            </form>
            <form class="inline" method="POST" action="{{ route('webhook.token.revoke') }}">
                @csrf
                <button type="submit" class="button danger">Revoke active token</button>
            </form>
        </div>
        <p class="muted">Webhook intake is part of the Team pilot plan. Generate a token only for a paid team.</p>
    </div>

    <div class="card">
        <h2>Actions received through the webhook</h2>
        @if ($submissions === [])
            <p class="muted">No actions have arrived through the endpoint yet.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Action</th>
                        <th>Intent</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($submissions as $action)
                        <tr>
                            <td class="mono">#{{ $action->id }}</td>
                            <td class="mono">{{ $action->action_type }}</td>
                            <td>{{ $action->intent }}</td>
                            <td class="mono">{{ $action->status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
