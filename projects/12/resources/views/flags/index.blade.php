@extends('layouts.app')

@section('title', 'Fraud flags')

@section('content')
    <div class="card">
        <h1>Fraud flags</h1>
        <form method="GET" action="{{ route('flags') }}" class="row">
            <label for="severity">Severity
                <select id="severity" name="severity">
                    <option value="">all</option>
                    <option value="high" {{ $severity === 'high' ? 'selected' : '' }}>high</option>
                    <option value="medium" {{ $severity === 'medium' ? 'selected' : '' }}>medium</option>
                    <option value="low" {{ $severity === 'low' ? 'selected' : '' }}>low</option>
                </select>
            </label>
            <button type="submit" class="button">Filter</button>
            <a class="button secondary" href="{{ route('flags.export', ['severity' => $severity]) }}">Export flags</a>
        </form>
    </div>

    <div class="card">
        @if ($flags->isEmpty())
            <p class="muted">No flags match that filter. A request scoring 80 or more is denied and flagged.</p>
        @else
            <table>
                <thead><tr><th>Flag</th><th>Merchant</th><th>Reason</th><th>Severity</th><th>Status</th><th>Review</th></tr></thead>
                <tbody>
                    @foreach ($flags as $flag)
                        <tr>
                            <td class="mono">#{{ $flag->id }}</td>
                            <td>{{ $flag->request?->merchant ?? '' }}</td>
                            <td class="ledger">{{ $flag->reason }}</td>
                            <td><span class="badge {{ $flag->severity }}">{{ $flag->severity }}</span></td>
                            <td>{{ $flag->reviewed ? 'reviewed' : 'open' }}</td>
                            <td>
                                <form class="inline" method="POST" action="{{ route('flags.review', $flag->id) }}">
                                    @csrf
                                    <button type="submit" class="button secondary" @if ($flag->reviewed) disabled @endif>Mark reviewed</button>
                                </form>
                                <form class="inline" method="POST" action="{{ route('flags.note', $flag->id) }}">
                                    @csrf
                                    <input type="text" name="note" value="{{ $flag->note ?? '' }}" placeholder="Add note" style="max-width:220px">
                                    <button type="submit" class="button secondary">Add note</button>
                                </form>
                                <a class="button secondary" href="{{ route('transactions.show', $flag->request_id) }}">Request</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
