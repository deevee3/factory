@extends('layouts.app')

@section('title', 'Anchor history')

@section('content')
    <div class="card">
        <h1>Anchor history — {{ $client->display_name }}</h1>
        <p class="muted">Every anchor this client has recorded, oldest first.</p>
    </div>

    @if ($anchors->isEmpty())
        <div class="card">
            <p class="muted">No anchors recorded yet.</p>
        </div>
    @else
        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>Anchor</th>
                        <th>Keyword</th>
                        <th>Recorded</th>
                        <th>Completed</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($anchors as $anchor)
                        <tr>
                            <td>{{ $anchor->anchor_text }}</td>
                            <td>{{ $anchor->anchor_keyword ?? '—' }}</td>
                            <td>{{ $anchor->created_at->format('M j, Y') }}</td>
                            <td>
                                <span class="badge {{ $anchor->isCompleted() ? 'done' : '' }}">
                                    {{ $anchor->isCompleted() ? 'yes' : 'no' }}
                                </span>
                                @if ($anchor->isCompleted())
                                    <span class="muted">{{ $anchor->completionEvents()->first()?->completed_at?->format('M j, Y H:i') }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
