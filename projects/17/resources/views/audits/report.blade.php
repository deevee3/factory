@extends('layouts.app')

@section('title', 'Audit report')

@section('content')
    <div class="card">
        <h2>Audit report: “{{ $audit->name }}”</h2>
        <p class="muted">
            <a href="{{ route('audits.show', $audit) }}">Back to the workspace</a>
            · <a href="{{ route('audits.history', $audit) }}">Audit history</a>
            · <a href="{{ route('audits.details', $audit) }}">Detail ledger</a>
        </p>
    </div>

    <div class="card">
        <h2>Which detail was used, and why</h2>
        @if ($details->count())
            @foreach ($details as $detail)
                <p>
                    <span class="badge {{ $detail->active ? 'active' : 'removed' }}">{{ $detail->detail }}</span>
                    <span class="muted">{{ $detail->active ? 'active' : 'removed by the user' }}</span>
                </p>
                @if ($detail->rule)
                    <p class="trace">
                        reason: task contained “{{ $detail->rule->keyword }}”
                        → rule “{{ $detail->rule->keyword }}” allowed detail “{{ $detail->detail }}”
                    </p>
                @else
                    <p class="muted">This detail has no rule attached to it.</p>
                @endif
            @endforeach
        @else
            <p class="muted">No personal detail was recorded for this audit.</p>
        @endif
    </div>

    <div class="card">
        <h2>Removals</h2>
        @if ($forgets->count())
            <table>
                <tr><th>Detail</th><th>Removed at</th></tr>
                @foreach ($forgets as $forget)
                    <tr>
                        <td><span class="badge removed">{{ $forget->detail?->detail }}</span></td>
                        <td class="muted">{{ $forget->forgotten_at?->format('Y-m-d H:i') ?? $forget->created_at->format('Y-m-d H:i') }}</td>
                    </tr>
                @endforeach
            </table>
        @else
            <p class="muted">Nothing has been forgotten in this audit.</p>
        @endif
    </div>

    <div class="card">
        <h2>Response history</h2>
        @if ($responses->count())
            <table>
                <tr><th>Control</th><th>Reply</th><th>Detail state</th><th>When</th></tr>
                @foreach ($responses as $response)
                    <tr>
                        <td>{{ ucfirst($response->action) }}</td>
                        <td>{{ $response->reply }}</td>
                        <td>{{ $response->detail ? ($response->detail->active ? 'active' : 'removed') : 'none' }}</td>
                        <td class="muted">{{ $response->created_at->format('Y-m-d H:i') }}</td>
                    </tr>
                @endforeach
            </table>
        @else
            <p class="muted">No controls have been run yet.</p>
        @endif
    </div>

    <div class="card">
        <h2>Download the audit</h2>
        @if ($canExport)
            <div class="row">
                <a class="button accent" href="{{ route('audits.csv', $audit) }}">Download CSV</a>
            </div>
            <p class="muted">Generated server-side from this audit's rows. Paid plan: {{ ucfirst($plan) }}.</p>
            @if ($exports->count())
                <p class="muted">Downloads so far: {{ $exports->count() }} (last {{ $exports->first()->created_at->toDateString() }}).</p>
            @endif
        @else
            <p>The Free plan shows the report but does not include the CSV export — that is the deliverable the
                buyer takes to their team.</p>
            <div class="row">
                <a class="button" href="{{ route('billing') }}">Upgrade to unlock CSV export</a>
            </div>
        @endif
    </div>
@endsection
