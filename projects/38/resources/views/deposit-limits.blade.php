@extends('layouts.app')

@section('title', 'Deposit-limit due list')

@section('content')
    <div class="card">
        <h2>Deposit-limit due list</h2>
        <p class="muted">
            Limits you still have to set, with a real due date. {{ $overdueCount }}
            {{ $overdueCount === 1 ? 'limit is' : 'limits are' }} overdue.
        </p>

        <form method="POST" action="{{ route('deposit-limits.store') }}" class="row" style="margin-top: 12px;">
            @csrf
            <input type="number" name="limit_amount" min="1" step="1" value="{{ old('limit_amount') }}" aria-label="Deposit limit amount ($)">
            <input type="date" name="due_date" value="{{ old('due_date', now()->addDay()->toDateString()) }}" aria-label="Due date">
            <button type="submit" class="button">Add limit</button>
        </form>
    </div>

    <div class="card">
        @if ($limits->isEmpty())
            <p class="muted">Nothing on the list. Add the deposit limit you keep meaning to set.</p>
        @else
            <table>
                <thead>
                    <tr><th>Limit</th><th>Due</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($limits as $limit)
                        <tr>
                            <td class="money">${{ number_format($limit->limit_amount, 2) }}</td>
                            <td>{{ $limit->due_date->toDateString() }}</td>
                            <td>
                                @if ($limit->status === 'set')
                                    <span class="done">Set</span>
                                @elseif ($limit->isOverdue())
                                    <span class="open">Overdue</span>
                                @else
                                    <span class="open">Due</span>
                                @endif
                            </td>
                            <td>
                                @if ($limit->status !== 'set')
                                    <form class="inline" method="POST" action="{{ route('deposit-limits.set', $limit->id) }}">
                                        @csrf
                                        <button type="submit" class="button cool">Mark set</button>
                                    </form>
                                @endif
                                <form class="inline" method="POST" action="{{ route('deposit-limits.delete', $limit->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="button secondary">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
