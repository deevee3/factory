@extends('layouts.app')

@section('title', 'Reports')

@section('content')
    <div class="card">
        <h1>Reports</h1>
        <p class="muted">Generated from the rows in the database — suggestion counts, accepted actions, ignored actions, and rule effectiveness.</p>

        <form class="row" method="GET" action="{{ route('reports.index') }}">
            <label for="month">Period</label>
            <select id="month" name="month">
                <option value="">All time</option>
                @foreach ($months as $availableMonth)
                    <option value="{{ $availableMonth }}" {{ $availableMonth === $month ? 'selected' : '' }}>{{ $availableMonth }}</option>
                @endforeach
            </select>
            <button type="submit" class="button secondary">Generate report</button>
            <a class="button" href="{{ route('reports.download') }}">Download CSV</a>
        </form>
    </div>

    <div class="card">
        <h2>Totals</h2>
        <table>
            <thead>
                <tr>
                    <th>Suggestions</th>
                    <th>Accepted</th>
                    <th>Ignored</th>
                    <th>Open</th>
                    <th>Rule runs</th>
                </tr>
            </thead>
            <tbody>
                <tr><td class="number">{{ $total }}</td><td class="number">{{ $accepted }}</td><td class="number">{{ $ignored }}</td><td class="number">{{ $open }}</td><td class="number">{{ $runs }}</td></tr>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Rule effectiveness</h2>
        <table>
            <thead>
                <tr>
                    <th>Rule</th>
                    <th>Generated</th>
                    <th>Accepted</th>
                    <th>Ignored</th>
                    <th>Effectiveness</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($ruleStats as $stat)
                    <tr><td>{{ $stat['rule']->name }}</td><td class="number">{{ $stat['generated'] }}</td><td class="number">{{ $stat['accepted'] }}</td><td class="number">{{ $stat['ignored'] }}</td><td class="number">{{ $stat['effectiveness'] }}%</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
