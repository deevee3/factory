@extends('layouts.app')

@section('title', '30-day checklist')

@section('content')
    <div class="card">
        <h1>30-day starter checklist</h1>
        <p class="muted">One skill, one income experiment, one social connection, one health habit.</p>
        @if ($progress)
            <div class="progress"><span style="width: {{ $progress['percent'] }}%"></span></div>
            <p class="progress-label">{{ $progress['done'] }} of {{ $progress['total'] }} items done ({{ $progress['percent'] }}%)</p>
        @endif
    </div>

    @if ($checklist)
        <div class="card">
            <h2>{{ $checklist->title }}</h2>
            <table>
                <thead><tr><th>Day</th><th>Item</th><th>Notes</th><th>Done</th></tr></thead>
                <tbody>
                    @foreach ($checklist->items as $item)
                        <tr>
                            <td>{{ $item->due_day }}</td>
                            <td class="{{ $item->status === 'done' ? 'done' : '' }}">{{ $item->title }}</td>
                            <td>
                                <form method="POST" action="{{ route('checklist.complete', $item) }}">
                                    @csrf
                                    <input type="text" name="notes" value="{{ $item->notes }}" placeholder="Add a note">
                                    <input type="hidden" name="done" value="{{ $item->status === 'done' ? '0' : '1' }}">
                                    <div class="row" style="margin-top: 6px;">
                                        <button type="submit" class="button">
                                            {{ $item->status === 'done' ? 'Reopen' : 'Mark complete' }}
                                        </button>
                                    </div>
                                </form>
                            </td>
                            <td>{{ $item->status === 'done' ? 'Done on '.$item->completed_at->toDateString() : 'open' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="card">
            <p class="muted">No checklist yet — save an assessment first.</p>
            <a class="button" href="{{ route('assessments.create') }}">Start assessment</a>
        </div>
    @endif
@endsection
