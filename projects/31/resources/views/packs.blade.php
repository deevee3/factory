@extends('layouts.app')

@section('title', 'Brief packs')

@section('content')
    <div class="card">
        <h2>Brief packs</h2>
        @if ($packs->isEmpty())
            <p class="muted">No packs saved yet. <a href="{{ route('briefs.create') }}">Build one</a> or run the
                <a href="{{ route('weekly') }}">weekly pipeline</a>.</p>
        @else
            <table>
                <thead>
                    <tr><th>Week</th><th>Product</th><th>Winner</th><th>Target</th><th>Status</th><th>Exports</th></tr>
                </thead>
                <tbody>
                    @foreach ($packs as $pack)
                        <tr>
                            <td><a href="{{ route('packs.show', $pack) }}">{{ $pack->week_start->toDateString() }}</a></td>
                            <td>{{ $pack->product?->name ?? '—' }}</td>
                            <td class="mono">{{ $pack->winner?->winner_id ?? '—' }}</td>
                            <td>{{ $pack->target_count }}</td>
                            <td><span class="badge {{ $pack->status === 'archived' ? '' : 'ok' }}">{{ $pack->status }}</span></td>
                            <td>{{ $pack->exports->count() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
