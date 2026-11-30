@extends('layouts.app')

@section('title', 'Export')

@section('content')
    <div class="card">
        <h1>Season export</h1>
        <p class="muted">Full season trips, recommendations, gear issues and market prices as CSV.</p>

        @if (! $isPaid)
            <div class="flash error">
                Export is a paid feature. Upgrade for $5/mo or $49 for the season, then download
                the CSV here.
            </div>
        @else
            <div class="row" style="margin-top: 12px;">
                <a class="button" href="{{ route('export.csv') }}?month={{ $filters['month'] }}">Download CSV</a>
            </div>
            <label for="month" class="muted">Optional month filter (YYYY-MM)</label>
            <input type="text" id="month" name="month" value="{{ $filters['month'] }}">
        @endif
    </div>

    <div class="card">
        <h2>Exports you have downloaded</h2>
        @if ($exports->isEmpty())
            <p class="muted">No exports yet.</p>
        @else
            <table>
                <thead><tr><th>File</th><th>Season</th><th>When</th><th>Downloads</th></tr></thead>
                <tbody>
                    @foreach ($exports as $export)
                        <tr>
                            <td>{{ $export->file_name }}</td>
                            <td>{{ $export->season }}</td>
                            <td>{{ $export->created_at->format('Y-m-d H:i') }}</td>
                            <td>{{ $export->download_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
