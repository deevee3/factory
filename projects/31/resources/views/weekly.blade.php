@extends('layouts.app')

@section('title', 'Weekly pipeline')

@section('content')
    <div class="card">
        <h2>Week of {{ $weekStart->toDateString() }}</h2>
        <p class="muted">Target this week: <strong>{{ $target }}</strong> variations
            (plan cap {{ $limits->max_variations }}, {{ $limits->max_weekly_packs }} pack(s) per week).
            {{ $packsThisWeek->count() }} pack(s) generated so far.</p>

        <form method="POST" action="{{ route('weekly.generate') }}">
            @csrf
            <label for="winner_id">Winner to run this week (optional — defaults to the rule library's default winner)</label>
            <select id="winner_id" name="winner_id">
                <option value="">Default winner</option>
                @foreach ($winners as $winner)
                    <option value="{{ $winner->id }}">{{ $winner->winner_id }} — “{{ $winner->hook }}”</option>
                @endforeach
            </select>
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Generate weekly pack</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Packs this week</h2>
        @if ($packsThisWeek->isEmpty())
            <p class="muted">Nothing generated this week yet.</p>
        @else
            <table>
                <thead><tr><th>Pack</th><th>Target</th><th>Status</th><th>Briefs</th></tr></thead>
                <tbody>
                    @foreach ($packsThisWeek as $pack)
                        <tr>
                            <td><a href="{{ route('packs.show', $pack) }}">#{{ $pack->id }}</a></td>
                            <td>{{ $pack->target_count }}</td>
                            <td><span class="badge {{ $pack->status === 'archived' ? '' : 'ok' }}">{{ $pack->status }}</span></td>
                            <td>{{ $pack->briefs->count() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>All packs</h2>
        <table>
            <thead><tr><th>Week</th><th>Target</th><th>Status</th></tr></thead>
            <tbody>
                @foreach ($packs as $pack)
                    <tr>
                        <td><a href="{{ route('packs.show', $pack) }}">{{ $pack->week_start->toDateString() }}</a></td>
                        <td>{{ $pack->target_count }}</td>
                        <td>{{ $pack->status }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
