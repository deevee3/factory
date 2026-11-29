@extends('layouts.app')

@section('title', 'Transactions and receipts')

@section('content')
    <div class="card">
        <h1>Transactions &amp; receipts</h1>
        <form method="GET" action="{{ route('transactions') }}" class="row">
            <label for="status">Status
                <select id="status" name="status">
                    <option value="">all</option>
                    <option value="approved" {{ $filters['status'] === 'approved' ? 'selected' : '' }}>approved</option>
                    <option value="limited" {{ $filters['status'] === 'limited' ? 'selected' : '' }}>limited</option>
                    <option value="denied" {{ $filters['status'] === 'denied' ? 'selected' : '' }}>denied</option>
                </select>
            </label>
            <label for="merchant">Merchant
                <input type="text" id="merchant" name="merchant" value="{{ $filters['merchant'] }}">
            </label>
            <label for="category">Category
                <input type="text" id="category" name="category" value="{{ $filters['category'] }}">
            </label>
            <label for="date">Date
                <input type="date" id="date" name="date" value="{{ $filters['date'] }}">
            </label>
            <button type="submit" class="button">Filter</button>
        </form>
        <div class="row" style="margin-top: 12px;">
            <a class="button secondary" href="{{ route('transactions.export', $filters) }}">Export CSV</a>
        </div>
    </div>

    <div class="card">
        @if ($requests->isEmpty())
            <p class="muted">No transactions match that filter.</p>
        @else
            <table>
                <thead><tr><th>Date</th><th>Card</th><th>Merchant</th><th>Category</th><th>Requested</th><th>Decision</th><th>Score</th><th>Approved</th><th>Receipt</th></tr></thead>
                <tbody>
                    @foreach ($requests as $request)
                        <tr>
                            <td class="mono">{{ $request->created_at->toDateString() }}</td>
                            <td class="mono">{{ $request->card_id }}</td>
                            <td><a href="{{ route('transactions.show', $request->id) }}">{{ $request->merchant }}</a></td>
                            <td>{{ $request->merchant_category }}</td>
                            <td class="number">${{ number_format($request->amount, 2) }}</td>
                            <td><span class="badge {{ $request->decision }}">{{ $request->decision }}</span></td>
                            <td class="number">{{ $request->score }}</td>
                            <td class="number">${{ number_format($request->approved_amount, 2) }}</td>
                            <td class="mono">{{ $request->receipt?->receipt_number ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
