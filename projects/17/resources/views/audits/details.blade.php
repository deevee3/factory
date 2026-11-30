@extends('layouts.app')

@section('title', 'Detail ledger')

@section('content')
    <div class="card">
        <h2>Detail ledger: “{{ $audit->name }}”</h2>
        <p class="muted">
            Every personal detail this audit holds, where it came from, and whether the user removed it.
            <a href="{{ route('audits.show', $audit) }}">Back to the workspace</a>
        </p>
    </div>

    <div class="card">
        @if ($details->count())
            <table>
                <tr><th>Detail</th><th>State</th><th>Rule that introduced it</th><th>Removed</th></tr>
                @foreach ($details as $detail)
                    <tr>
                        <td>{{ $detail->detail }}</td>
                        <td>
                            <span class="badge {{ $detail->active ? 'active' : 'removed' }}">
                                {{ $detail->active ? 'active' : 'removed' }}
                            </span>
                        </td>
                        <td class="muted">{{ $detail->rule ? '“'. $detail->rule->keyword .'" in the task' : 'no rule' }}</td>
                        <td class="muted">{{ $detail->forgets->first()?->forgotten_at?->format('Y-m-d H:i') ?? '—' }}</td>
                    </tr>
                @endforeach
            </table>
        @else
            <p class="muted">No personal details in this audit.</p>
        @endif
    </div>
@endsection
