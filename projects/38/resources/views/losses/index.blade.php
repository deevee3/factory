@extends('layouts.app')

@section('title', 'Logbook')

@section('content')
    <div class="card">
        <h2>Logbook</h2>
        <p class="muted">Every hangover you logged, filterable by date, platform, and emotional trigger.</p>

        <form method="GET" action="{{ route('logbook') }}" class="row" style="margin-top: 12px;">
            <input type="date" name="date" value="{{ $filters['date'] }}" aria-label="Filter by date">
            <select name="platform" aria-label="Filter by platform">
                <option value="">Any platform</option>
                @foreach ($platforms as $platform)
                    <option value="{{ $platform->platform }}" {{ $filters['platform'] === $platform->platform ? 'selected' : '' }}>{{ ucfirst($platform->platform) }}</option>
                @endforeach
            </select>
            <select name="emotion" aria-label="Filter by trigger">
                <option value="">Any trigger</option>
                <option value="anger" {{ $filters['emotion'] === 'anger' ? 'selected' : '' }}>Anger</option>
                <option value="regret" {{ $filters['emotion'] === 'regret' ? 'selected' : '' }}>Regret</option>
                <option value="fomo" {{ $filters['emotion'] === 'fomo' ? 'selected' : '' }}>FOMO</option>
                <option value="revenge_trade" {{ $filters['emotion'] === 'revenge_trade' ? 'selected' : '' }}>Revenge trade</option>
            </select>
            <button type="submit" class="button secondary">Filter</button>
        </form>
    </div>

    <div class="card">
        @if ($losses->isEmpty())
            <p class="muted">No logs match that filter. Log a hangover to start the ledger.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Platform</th>
                        <th>Loss</th>
                        <th>Hours</th>
                        <th>Trigger</th>
                        <th>Total cost</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($losses as $loss)
                        <tr>
                            <td>{{ $loss->loss_time->format('Y-m-d H:i') }}</td>
                            <td>{{ $loss->platform }}</td>
                            <td class="money">${{ number_format($loss->loss_amount, 2) }}</td>
                            <td>{{ number_format($loss->hours_spent, 1) }} h</td>
                            <td>{{ $loss->emotion }}</td>
                            <td class="money">${{ number_format($loss->cost(), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="muted">
                Total logged cost: ${{ number_format($losses->sum(fn ($loss) => $loss->cost()), 2) }}
                across {{ $losses->count() }} {{ $losses->count() === 1 ? 'hangover' : 'hangovers' }}.
            </p>
        @endif
    </div>
@endsection
