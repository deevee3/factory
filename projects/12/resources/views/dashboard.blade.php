@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h1>{{ $team->name }}</h1>
        <p class="muted">Plan: <strong>{{ ucfirst($team->plan) }}</strong> · billing: {{ $team->billing_status }}
            · monthly spend limit: <span class="mono">${{ number_format($team->monthlyLimit(), 2) }}</span>
            · spent this month: <span class="mono">${{ number_format($spentThisMonth, 2) }}</span></p>

        <div class="stat">
            @foreach ($cards as $card)
                <div>
                    <span>{{ $card->card_id }} · {{ $card->status }}</span>
                    <strong>${{ number_format($card->remaining_budget, 2) }}</strong>
                    <span>of ${{ number_format($card->monthly_budget, 2) }} · daily ${{ number_format($card->daily_limit, 2) }} · max ${{ number_format($card->max_amount, 2) }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="card">
        <h2>Quick spend request</h2>
        <form method="POST" action="{{ route('requests.store') }}">
            @csrf
            <div class="row">
                <label for="amount">Amount
                    <input type="number" id="amount" name="amount" min="0.01" step="0.01" value="50">
                </label>
                <label for="merchant">Merchant
                    <input type="text" id="merchant" name="merchant" value="GitHub Copilot">
                </label>
                <label for="merchant_category">Category
                    <input type="text" id="merchant_category" name="merchant_category" value="software">
                </label>
            </div>
            <div class="row">
                <label for="card_id">Card
                    <input type="text" id="card_id" name="card_id" value="{{ $cards->first()?->card_id ?? 'AGENT-001' }}">
                </label>
                <label for="purpose">Purpose
                    <input type="text" id="purpose" name="purpose" value="agent tooling">
                </label>
                <button type="submit" class="button">Submit request</button>
            </div>
        </form>
        <p class="muted">Need the full form (context, other cards)?
            <a href="{{ route('requests.create') }}">Spend request page</a>.</p>
    </div>

    <div class="card">
        <h2>Recent requests</h2>
        @if ($requests->isEmpty())
            <p class="muted">No spend requests yet. Submit one above.</p>
        @else
            <table>
                <thead><tr><th>Merchant</th><th>Amount</th><th>Decision</th><th>Score</th><th>Approved</th><th>Receipt</th><th>Flag</th></tr></thead>
                <tbody>
                    @foreach ($requests as $request)
                        <tr>
                            <td><a href="{{ route('transactions.show', $request->id) }}">{{ $request->merchant }}</a></td>
                            <td class="number">${{ number_format($request->amount, 2) }}</td>
                            <td><span class="badge {{ $request->decision }}">{{ $request->decision }}</span></td>
                            <td class="number">{{ $request->score }}</td>
                            <td class="number">${{ number_format($request->approved_amount, 2) }}</td>
                            <td class="mono">{{ $request->receipt?->receipt_number ?? '—' }}</td>
                            <td>{{ $request->flags()->count() ? $request->flags()->first()->severity : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <div class="row" style="margin-top: 12px;">
            <a class="button secondary" href="{{ route('transactions') }}">View receipts</a>
            <a class="button secondary" href="{{ route('flags') }}">View fraud flags</a>
            <a class="button secondary" href="{{ route('audit.export') }}">Export audit CSV</a>
        </div>
    </div>

    <div class="card">
        <h2>Fraud flags</h2>
        @if ($flags->isEmpty())
            <p class="muted">No flags. A request scoring 80 or more is denied and flagged.</p>
        @else
            <ul>
                @foreach ($flags as $flag)
                    <li><span class="badge {{ $flag->severity }}">{{ $flag->severity }}</span>
                        {{ $flag->reason }} — {{ $flag->reviewed ? 'reviewed' : 'open' }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
