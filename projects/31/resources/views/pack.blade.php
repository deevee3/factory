@extends('layouts.app')

@section('title', 'Brief pack')

@section('content')
    <div class="card">
        <h2>Pack #{{ $pack->id }} — week of {{ $pack->week_start->toDateString() }}</h2>
        <p class="muted">
            Product: {{ $pack->product?->name ?? 'none' }} ·
            Winner: <span class="mono">{{ $pack->winner?->winner_id ?? 'none' }}</span>
            <span class="mono">“{{ $pack->winner?->hook }}”</span> ·
            Target: {{ $pack->target_count }} ·
            Status: {{ $pack->status }}
        </p>
        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('packs.export', $pack) }}?format=csv">Export CSV</a>
            <a class="button secondary" href="{{ route('packs.export', $pack) }}?format=json">Export JSON</a>
            <form class="inline" method="POST" action="{{ route('packs.archive', $pack) }}">
                @csrf
                <button type="submit" class="button secondary">Archive</button>
            </form>
            <form class="inline" method="POST" action="{{ route('packs.delete', $pack) }}" onsubmit="return confirm('Delete this pack and its briefs?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="button danger">Delete</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h2>Briefs ({{ $briefs->count() }})</h2>
        <table>
            <thead>
                <tr><th>#</th><th>Hook</th><th>Body</th><th>CTA</th><th>Format</th><th>Preview label</th></tr>
            </thead>
            <tbody>
                @foreach ($briefs as $brief)
                    <tr>
                        <td>{{ $brief->variation_number }}</td>
                        <td class="mono">{{ $brief->hook }}</td>
                        <td class="mono">{{ $brief->body }}</td>
                        <td class="mono">{{ $brief->cta }}</td>
                        <td>{{ $brief->format }}</td>
                        <td>{{ $brief->preview_label }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Export history</h2>
        @if ($exports->isEmpty())
            <p class="muted">No exports recorded for this pack yet.</p>
        @else
            <table>
                <thead><tr><th>Format</th><th>File</th><th>When</th></tr></thead>
                <tbody>
                    @foreach ($exports as $export)
                        <tr>
                            <td>{{ $export->format }}</td>
                            <td class="mono">{{ $export->file_name }}</td>
                            <td>{{ $export->created_at->toDateString() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
