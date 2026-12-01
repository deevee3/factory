@extends('layouts.app')

@section('title', 'Target URLs')

@section('content')
    <h1>Target URLs</h1>
    <p class="muted">Add the company, the page to watch, and who the teardown should go to.
        Free accounts get one manual target; Pilot unlocks unlimited targets.</p>

    <div class="card">
        <h2>Add a target</h2>
        @if ($freeTargetLimitReached)
            <p class="muted">You already have one target on the Free plan.
                <a href="{{ route('billing') }}">Subscribe to Pilot</a> to add more.</p>
        @endif
        <form method="POST" action="{{ route('targets.store') }}">
            @csrf
            <label for="company">Company</label>
            <input type="text" id="company" name="company" required>

            <label for="url">URL</label>
            <input type="url" id="url" name="url" required placeholder="https://example.com/checkout">

            <label for="recipient_name">Recipient name</label>
            <input type="text" id="recipient_name" name="recipient_name" required>

            <label for="recipient_email">Recipient email</label>
            <input type="email" id="recipient_email" name="recipient_email" required>

            <label for="trigger_type">Trigger type</label>
            <select id="trigger_type" name="trigger_type" required>
                @foreach ($rules as $rule)
                    <option value="{{ $rule->trigger_type }}">{{ $rule->trigger_type }}</option>
                @endforeach
            </select>

            <label for="evidence_note">Evidence note (manual triggers such as missing mobile CTA)</label>
            <textarea id="evidence_note" name="evidence_note" placeholder="What you saw on the mobile view"></textarea>

            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Save target</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Targets</h2>
        @if ($targets->isEmpty())
            <p class="empty">No targets saved yet.</p>
        @else
            <table>
                <thead>
                    <tr><th>Company</th><th>URL</th><th>Recipient</th><th>Trigger</th><th>Status</th><th>Last check</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($targets as $target)
                        <tr>
                            <td>{{ $target->company }}</td>
                            <td class="mono">{{ $target->url }}</td>
                            <td>{{ $target->recipient_name }} &lt;{{ $target->recipient_email }}&gt;</td>
                            <td>{{ $target->trigger_type }}</td>
                            <td><span class="badge {{ $target->status }}">{{ $target->status }}</span></td>
                            <td class="mono">{{ $target->last_checked_at ? $target->last_checked_at->format('Y-m-d H:i') : 'never' }}</td>
                            <td>
                                <form class="inline" method="POST" action="{{ route('targets.check', $target) }}">
                                    @csrf
                                    <button type="submit" class="button secondary">Run check</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
