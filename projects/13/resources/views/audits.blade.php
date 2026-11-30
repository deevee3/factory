@extends('layouts.app')

@section('title', 'Audit history')

@section('content')
    <div class="card">
        <h1>Audit history</h1>

        <table>
            <thead>
                <tr><th>Week</th><th>Tasks</th><th>Fake-work score</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($audits as $audit)
                    <tr>
                        <td>{{ $audit->week_start ? $audit->week_start->format('M j, Y') : '—' }}</td>
                        <td class="number">{{ $audit->tasks->count() }}</td>
                        <td class="number">{{ $audit->fake_work_score !== null ? number_format($audit->fake_work_score, 1).'%' : 'not saved' }}</td>
                        <td><span class="badge {{ $audit->status }}">{{ $audit->status }}</span></td>
                        <td>
                            <a href="{{ route('audit.show', $audit) }}">Open</a>
                            <form class="inline" method="POST" action="{{ route('audits.delete', $audit) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="button secondary">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="muted">No saved audits yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
