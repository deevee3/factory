@extends('layouts.app')

@section('title', 'Feeling tracker')

@section('content')
    <div class="card">
        <h1>How did the swap feel?</h1>
        <p class="muted">
            Rate 1 (rough) to 5 (good) for energy, digestion, skin, and mood.
            These numbers are what the dashboard trend is built from.
            @if (! $user->isPaid())
                Free plan: {{ $logLimit }} logs.
            @endif
        </p>

        @if ($swaps->isEmpty())
            <p class="muted">Choose a swap first — the tracker logs a feeling against one.</p>
        @else
            <form method="POST" action="{{ route('feelings.store') }}" style="margin-top: 12px;">
                @csrf
                <label for="swap_id">Swap</label>
                <select id="swap_id" name="swap_id">
                    @foreach ($swaps as $swap)
                        <option value="{{ $swap->id }}">
                            {{ $swap->item->name }} → {{ $swap->swap_text }}
                        </option>
                    @endforeach
                </select>

                <div class="row" style="margin-top: 10px;">
                    <label for="energy">Energy</label>
                    <input type="number" id="energy" name="energy" min="1" max="5" value="3">
                    <label for="digestion">Digestion</label>
                    <input type="number" id="digestion" name="digestion" min="1" max="5" value="3">
                    <label for="skin">Skin</label>
                    <input type="number" id="skin" name="skin" min="1" max="5" value="3">
                    <label for="mood">Mood</label>
                    <input type="number" id="mood" name="mood" min="1" max="5" value="3">
                </div>

                <label for="note">Note (optional)</label>
                <textarea id="note" name="note" placeholder="Two days in, less afternoon slump"></textarea>

                <div class="row" style="margin-top: 10px;">
                    <button type="submit" class="button">Save log</button>
                </div>
            </form>
        @endif
    </div>

    <div class="card">
        <h2>Recent logs</h2>
        @if ($logs->isEmpty())
            <p class="muted">No logs yet.</p>
        @else
            <table>
                <thead>
                    <tr><th>Swap</th><th>Energy</th><th>Digestion</th><th>Skin</th><th>Mood</th><th>Average</th><th>Note</th><th>When</th></tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td>{{ $log->swap?->swap_text ?? '—' }}</td>
                            <td class="number">{{ $log->energy }}</td>
                            <td class="number">{{ $log->digestion }}</td>
                            <td class="number">{{ $log->skin }}</td>
                            <td class="number">{{ $log->mood }}</td>
                            <td class="number">{{ $log->average() }}</td>
                            <td>{{ $log->note }}</td>
                            <td>{{ $log->logged_at->toDateString() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
