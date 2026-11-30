@extends('layouts.app')

@section('title', 'Draw history')

@section('content')
    <div class="card">
        <h2>Draw history</h2>
        <p class="muted">Every draw you ran, with the prompt, the date, and the categories it returned.</p>
        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('draw') }}">New draw</a>
        </div>
    </div>

    <div class="card">
        @if ($draws->isEmpty())
            <p class="muted">No draws stored yet.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Prompt</th>
                        <th>Date</th>
                        <th>Categories</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($draws as $draw)
                        <tr>
                            <td><a href="{{ route('draws.show', $draw->id) }}">{{ $draw->prompt !== '' ? $draw->prompt : '(blank)' }}</a></td>
                            <td>{{ $draw->created_at->toDateTimeString() }}</td>
                            <td>{{ implode(', ', $categoriesByDraw[$draw->id] ?? []) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
