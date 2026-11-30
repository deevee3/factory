@extends('layouts.app')

@section('title', 'Assistant preview')

@section('content')
    <div class="card">
        <h2>Ask me · Why did you use this? · Forget this</h2>
        <p class="muted">
            <a href="{{ route('audits.show', $audit) }}">Back to the workspace</a>
            · <a href="{{ route('audits.tasks', $audit) }}">Sample tasks</a>
            · <a href="{{ route('audits.rules', $audit) }}">Rules editor</a>
        </p>
        <p>
            Previewing against the most recent sample task:
            @if ($task)
                <strong>{{ $task->task_text }}</strong>
            @else
                none yet — add one first.
            @endif
        </p>

        <div class="row" style="margin-top: 14px;">
            <form method="POST" action="{{ route('audits.ask', $audit) }}">
                @csrf
                <button type="submit" class="button">Ask me</button>
            </form>
            <form method="POST" action="{{ route('audits.why', $audit) }}">
                @csrf
                <button type="submit" class="button secondary">Why did you use this?</button>
            </form>
            @foreach ($details as $detail)
                <form method="POST" action="{{ route('audits.forget', $audit) }}">
                    @csrf
                    <input type="hidden" name="detail_id" value="{{ $detail->id }}">
                    <button type="submit" class="button secondary" {{ $detail->active ? '' : 'disabled' }}>
                        Forget “{{ $detail->detail }}”
                    </button>
                </form>
            @endforeach
        </div>
    </div>

    <div class="card">
        <h2>Details in this audit</h2>
        @if ($details->count())
            @foreach ($details as $detail)
                <p>
                    <span class="badge {{ $detail->active ? 'active' : 'removed' }}">{{ $detail->detail }}</span>
                    <span class="muted">{{ $detail->active ? 'active' : 'removed by Forget this' }}</span>
                </p>
                @if ($detail->rule)
                    <p class="trace">rule: if task contains “{{ $detail->rule->keyword }}” → “{{ $detail->detail }}”</p>
                @endif
            @endforeach
        @else
            <p class="muted">No personal details in this audit.</p>
        @endif
    </div>

    <div class="card">
        <h2>Responses</h2>
        @if ($responses->count())
            <table>
                <tr><th>Control</th><th>Reply</th><th>Detail</th><th>When</th></tr>
                @foreach ($responses as $response)
                    <tr>
                        <td>{{ ucfirst($response->action) }}</td>
                        <td>
                            {{ $response->reply }}
                            @if ($response->action === 'why' && $response->detail)
                                <p class="trace">
                                    trace: keyword “{{ $response->detail->rule?->keyword ?? 'none' }}”
                                    · detail “{{ $response->detail->detail }}”
                                    · task “{{ $response->task?->task_text ?? 'none' }}”
                                    · {{ $response->created_at->format('Y-m-d H:i') }}
                                </p>
                            @endif
                        </td>
                        <td>{{ $response->detail?->detail ?? 'none' }}</td>
                        <td class="muted">{{ $response->created_at->format('Y-m-d H:i') }}</td>
                    </tr>
                @endforeach
            </table>
        @else
            <p class="muted">Nothing has been asked yet.</p>
        @endif
    </div>
@endsection
