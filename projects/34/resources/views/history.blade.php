@extends('layouts.app')

@section('title', 'History')

@section('content')
    <div class="card">
        <h1>History</h1>
        <p class="muted">Saved items, swaps, and feeling logs — read straight from the shared database.</p>

        <form method="GET" action="{{ route('history.index') }}" class="row" style="margin-top: 12px;">
            <input type="text" name="item" value="{{ $filters['item'] }}" placeholder="Filter by item name">
            <select name="flag">
                <option value="">Any flag</option>
                @foreach (\App\Models\Rule::ordered() as $rule)
                    <option value="{{ $rule->flag_name }}" {{ $filters['flag'] === $rule->flag_name ? 'selected' : '' }}>{{ $rule->flag_name }}</option>
                @endforeach
            </select>
            <input type="date" name="since" value="{{ $filters['since'] }}">
            <input type="date" name="until" value="{{ $filters['until'] }}">
            <button type="submit" class="button secondary">Filter</button>
        </form>
    </div>

    <div class="card">
        <h2>Saved items</h2>
        @if ($saved->isEmpty())
            <p class="muted">Nothing saved.</p>
        @else
            <table>
                <thead>
                    <tr><th>Item</th><th>Flags</th><th>Score</th><th>Saved</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($saved as $row)
                        <tr>
                            <td><a href="{{ route('items.show', $row->item) }}">{{ $row->item->name }}</a></td>
                            <td>{{ implode(', ', $row->item->flags()) }}</td>
                            <td class="number">{{ $row->item->score }}</td>
                            <td>{{ $row->saved_at->toDateString() }}</td>
                            <td>
                                <form class="inline" method="POST" action="{{ route('history.saved.delete', $row) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="button danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Swaps</h2>
        @if ($swaps->isEmpty())
            <p class="muted">No swaps recorded.</p>
        @else
            <table>
                <thead>
                    <tr><th>Item</th><th>Swap</th><th>Status</th><th>Started</th></tr>
                </thead>
                <tbody>
                    @foreach ($swaps as $swap)
                        <tr>
                            <td>{{ $swap->item->name }}</td>
                            <td>{{ $swap->swap_text }}</td>
                            <td>{{ $swap->status }}</td>
                            <td>{{ $swap->created_at->toDateString() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Feeling logs</h2>
        @if ($logs->isEmpty())
            <p class="muted">No feeling logs.</p>
        @else
            <table>
                <thead>
                    <tr><th>Swap</th><th>Energy</th><th>Digestion</th><th>Skin</th><th>Mood</th><th>Logged</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td>{{ $log->swap?->swap_text ?? '—' }}</td>
                            <td class="number">{{ $log->energy }}</td>
                            <td class="number">{{ $log->digestion }}</td>
                            <td class="number">{{ $log->skin }}</td>
                            <td class="number">{{ $log->mood }}</td>
                            <td>{{ $log->logged_at->toDateString() }}</td>
                            <td>
                                <form class="inline" method="POST" action="{{ route('history.logs.delete', $log) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="button danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
