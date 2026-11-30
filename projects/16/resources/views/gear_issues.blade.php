@extends('layouts.app')

@section('title', 'Gear issues')

@section('content')
    <div class="card">
        <h1>Gear issues</h1>
        <p class="muted">An open gear issue puts the gear call first in your recommendations. Mark it fixed and the engine re-runs.</p>

        <form method="POST" action="{{ route('gear_issues.store') }}">
            @csrf
            <label for="trip_id">Trip</label>
            <select id="trip_id" name="trip_id" required>
                @foreach ($trips as $trip)
                    <option value="{{ $trip->id }}">
                        {{ $trip->trip_date->format('Y-m-d') }} — {{ $trip->location }}
                    </option>
                @endforeach
            </select>

            <label for="issue_type">Issue</label>
            <select id="issue_type" name="issue_type" required>
                @foreach ($gearOptions as $value => $label)
                    @if ($value !== '')
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endif
                @endforeach
            </select>

            <label for="severity">Severity</label>
            <select id="severity" name="severity">
                <option value="low">Low</option>
                <option value="medium" selected>Medium</option>
                <option value="high">High</option>
            </select>

            <label for="notes">Notes</label>
            <input type="text" id="notes" name="notes" value="">

            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Log gear issue</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>All gear issues</h2>
        @if ($issues->isEmpty())
            <p class="muted">No gear issues logged. That is a good day at the dock.</p>
        @else
            <table>
                <thead><tr><th>Issue</th><th>Severity</th><th>Trip</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @foreach ($issues as $issue)
                        <tr>
                            <td>{{ $issue->issue_type }}</td>
                            <td>{{ $issue->severity }}</td>
                            <td><a href="{{ route('trips.show', $issue->trip_id) }}">{{ $issue->trip?->location }}</a></td>
                            <td>
                                <span class="badge {{ $issue->isOpen() ? 'open' : 'fixed' }}">
                                    {{ $issue->isOpen() ? 'open' : 'fixed '.$issue->fixed_at->format('Y-m-d') }}
                                </span>
                            </td>
                            <td>
                                @if ($issue->isOpen())
                                    <form class="inline" method="POST" action="{{ route('gear_issues.fix', $issue->id) }}">
                                        @csrf
                                        <button type="submit" class="button secondary">Mark fixed</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
