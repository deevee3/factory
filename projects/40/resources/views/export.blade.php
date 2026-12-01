@extends('layouts.app')

@section('title', 'Export')

@section('content')
    <div class="card">
        <h2>Export your data</h2>
        <p class="muted">
            A plain-text CSV of every check-in, suggested action and summary written from the
            couple's records. Pilot plan only.
        </p>

        @if ($canExport)
            <div class="row" style="margin-top: 12px;">
                <a class="button" href="{{ route('export.csv') }}">Download CSV</a>
                <a class="button secondary" href="{{ route('dashboard') }}">Back to dashboard</a>
            </div>
        @else
            <p class="muted">Export is part of the Pilot plan ($15/mo).</p>
            <div class="row" style="margin-top: 12px;">
                <a class="button" href="{{ route('billing') }}">See billing</a>
            </div>
        @endif
    </div>

    @if ($couple)
        <div class="card">
            <h2>What is stored</h2>
            <p class="muted">
                {{ $couple->checkIns()->count() }} check-ins,
                {{ $couple->conflicts()->count() }} conflicts,
                {{ $couple->actions()->count() }} actions,
                {{ $couple->summaries()->count() }} summaries.
            </p>
        </div>
    @endif
@endsection
