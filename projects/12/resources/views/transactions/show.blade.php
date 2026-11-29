@extends('layouts.app')

@section('title', 'Receipt')

@section('content')
    <div class="card">
        <h1>Receipt {{ $receipt?->receipt_number ?? '(none issued)' }}</h1>
        <table>
            <tbody>
                <tr><th>Card</th><td class="mono">{{ $spendRequest->card_id }}</td></tr>
                <tr><th>Merchant</th><td>{{ $spendRequest->merchant }}</td></tr>
                <tr><th>Category</th><td>{{ $spendRequest->merchant_category }}</td></tr>
                <tr><th>Purpose</th><td>{{ $spendRequest->purpose }}</td></tr>
                <tr><th>Requested amount</th><td class="number">${{ number_format($spendRequest->amount, 2) }}</td></tr>
                <tr><th>Decision</th><td><span class="badge {{ $spendRequest->decision }}">{{ $spendRequest->decision }}</span> (score {{ $spendRequest->score }})</td></tr>
                <tr><th>Approved amount</th><td class="number">${{ number_format($spendRequest->approved_amount, 2) }}</td></tr>
                <tr><th>Issued</th><td class="mono">{{ $receipt?->issued_at?->format('Y-m-d H:i') ?? '—' }}</td></tr>
            </tbody>
        </table>
        <p class="muted">Context: {{ $spendRequest->context }}</p>
    </div>

    @if ($flags->isNotEmpty())
        <div class="card">
            <h2>Fraud flags on this request</h2>
            <ul>
                @foreach ($flags as $flag)
                    <li><span class="badge {{ $flag->severity }}">{{ $flag->severity }}</span> {{ $flag->reason }}
                        — {{ $flag->reviewed ? 'reviewed' : 'open' }}@if ($flag->note): {{ $flag->note }}@endif</li>
                @endforeach
            </ul>
        </div>
    @endif

    <p><a class="button secondary" href="{{ route('transactions') }}">Back to transactions</a></p>
@endsection
