@extends('layouts.app')

@section('title', 'Pilot status')

@section('content')
    <div class="card">
        <h2>Pilot status for “{{ $audit->name }}”</h2>
        <p class="muted">
            <a href="{{ route('audits.show', $audit) }}">Back to the workspace</a>
            · <a href="{{ route('audits.report', $audit) }}">Audit report</a>
        </p>

        <p>Buyer: <strong>{{ $pilot->buyer_name ?: 'not named yet' }}</strong></p>
        <p>
            Status:
            <span class="badge {{ $pilot->status === 'paid' ? 'paid' : 'pending' }}">{{ ucfirst($pilot->status) }}</span>
        </p>
        @if ($pilot->paid_amount)
            <p>Paid: ${{ number_format((float) $pilot->paid_amount, 2) }} on {{ $pilot->paid_at?->toDateString() }}</p>
        @endif
        <p class="muted">Plan access for this account: {{ ucfirst($plan) }}.</p>
    </div>

    <div class="card">
        <h2>Record the pilot</h2>
        <form method="POST" action="{{ route('audits.pilot.record', $audit) }}">
            @csrf

            <label for="buyer_name">Buyer</label>
            <input type="text" id="buyer_name" name="buyer_name" value="{{ old('buyer_name', $pilot->buyer_name) }}" required>

            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="pending" {{ old('status', $pilot->status) === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="signed" {{ old('status', $pilot->status) === 'signed' ? 'selected' : '' }}>Signed</option>
                <option value="paid" {{ old('status', $pilot->status) === 'paid' ? 'selected' : '' }}>Paid</option>
            </select>

            <label for="paid_amount">Amount paid (USD)</label>
            <input type="text" id="paid_amount" name="paid_amount" value="{{ old('paid_amount', $pilot->paid_amount) }}">

            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Record pilot status</button>
            </div>
        </form>

        <p class="muted">Marking the pilot paid grants Audit Pilot access: full report, custom rules, CSV export.</p>
    </div>
@endsection
