@extends('layouts.app')

@section('title', 'Staff report')

@section('content')
    <div class="card">
        <h1>Staff report — {{ $org->name }}</h1>
        <p class="muted">
            Data comes from the shared database, not browser state.
            Filter: {{ $filter }} · {{ count($rows) }} clients.
        </p>
        <div class="row" style="margin-top: 12px;">
            <a class="button secondary" href="{{ route('report.index', ['status' => 'all']) }}">All</a>
            <a class="button secondary" href="{{ route('report.index', ['status' => 'completed']) }}">Completed</a>
            <a class="button secondary" href="{{ route('report.index', ['status' => 'incomplete']) }}">Not completed</a>
            <a class="button" href="{{ route('report.export', ['status' => $filter]) }}">Export CSV</a>
            <form class="inline" method="POST" action="{{ route('report.generate') }}">
                @csrf
                <input type="text" name="report_name" value="Pilot report — {{ now()->format('Y-m-d') }}">
                <button type="submit" class="button secondary">Generate pilot report</button>
            </form>
        </div>
        @if (! $org->isPaid())
            <p class="muted">
                CSV export and the pilot report template need an Org License ($1,000 one-time).
                <a href="{{ route('billing') }}">Open billing</a> to buy it, or stay on the Pilot Org plan.
            </p>
        @endif
    </div>

    <div class="card">
        <h2>Client status</h2>
        @if ($rows === [])
            <p class="muted">No clients match this filter.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Anchor</th>
                        <th>Next action</th>
                        <th>Completed</th>
                        <th>Last completion</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>{{ $row['client'] }}</td>
                            <td>{{ $row['anchor'] ?: '—' }}</td>
                            <td>{{ $row['next_action'] ?: '—' }}</td>
                            <td>{{ $row['completed'] }}</td>
                            <td>{{ $row['last_completed_at'] ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Generated pilot reports</h2>
        @if ($reports->isEmpty())
            <p class="muted">No pilot reports generated yet.</p>
        @else
            <ul>
                @foreach ($reports as $report)
                    <li>
                        <a href="{{ route('report.download', $report) }}">{{ $report->report_name }}</a>
                        — {{ $report->generated_at->format('M j, Y H:i') }}
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
