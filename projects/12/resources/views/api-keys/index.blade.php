@extends('layouts.app')

@section('title', 'API keys')

@section('content')
    <div class="card">
        <h1>API keys</h1>
        <p class="muted">Agents submit spend requests programmatically with a key from this page.
            Endpoint: <code class="mono">POST {{ config('app.url') }}/api/spend-requests</code> with the header
            <code class="mono">Authorization: Bearer &lt;key&gt;</code> and the JSON body
            <code class="mono">amount, merchant, merchant_category, purpose, card_id, context</code>.</p>

        <form method="POST" action="{{ route('api-keys.generate') }}">
            @csrf
            <button type="submit" class="button">Generate key</button>
        </form>
    </div>

    @if ($newKey)
        <div class="card">
            <h2>New key</h2>
            <input type="text" id="api-key-value" class="mono" value="{{ $newKey }}" readonly>
            <div class="row" style="margin-top: 10px;">
                <button type="button" class="button secondary" id="copy-key">Copy key</button>
            </div>
            <p class="muted">Only the SHA-256 hash is stored, so copy it now — it is not shown again.</p>
        </div>
    @endif

    <div class="card">
        <h2>Keys</h2>
        @if ($keys->isEmpty())
            <p class="muted">No keys yet. Generate one to let your agents call the API.</p>
        @else
            <table>
                <thead><tr><th>Key</th><th>Created</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    @foreach ($keys as $key)
                        <tr>
                            <td class="mono">{{ $key->key_prefix }}…</td>
                            <td class="mono">{{ $key->created_at->toDateString() }}</td>
                            <td>{{ $key->revoked_at ? 'revoked' : 'active' }}</td>
                            <td>
                                @if (! $key->revoked_at)
                                    <form class="inline" method="POST" action="{{ route('api-keys.revoke', $key->id) }}">
                                        @csrf
                                        <button type="submit" class="button danger">Revoke</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <script>
        document.getElementById('copy-key')?.addEventListener('click', function () {
            const field = document.getElementById('api-key-value');
            navigator.clipboard?.writeText(field.value)
                .then(() => { field.value = field.value + ' (copied)'; })
                .catch(() => { field.focus(); field.select(); });
        });
    </script>
@endsection
