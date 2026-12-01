@extends('layouts.app')

@section('title', 'Export preview')

@section('content')
    <div class="card">
        <h2>Export preview — pack #{{ $pack->id }}</h2>
        <div class="row">
            <a class="button secondary" href="{{ route('packs.export', $pack) }}?format=csv">CSV</a>
            <a class="button secondary" href="{{ route('packs.export', $pack) }}?format=json">JSON</a>
        </div>
        <p class="muted">{{ $briefs->count() }} row(s), rendered from app_31_briefs. Downloading writes the file
            to <code>storage/app/public/exports/</code> and records the export.</p>
        <pre>{{ $preview }}</pre>
        <form method="POST" action="{{ route('packs.download', $pack) }}">
            @csrf
            <input type="hidden" name="format" value="{{ $format }}">
            <button type="submit" class="button">Download {{ strtoupper($format) }}</button>
        </form>
        <p><a href="{{ route('packs.show', $pack) }}">Back to pack</a></p>
    </div>
@endsection
