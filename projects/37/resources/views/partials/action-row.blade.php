<tr>
    <td class="mono">#{{ $action->id }}</td>
    <td>
        <a href="{{ route('actions.show', $action->id) }}">{{ $action->intent }}</a>
        <div class="muted">{{ $action->target }} · {{ $action->expected_effect }}</div>
    </td>
    <td class="mono">{{ $action->action_type }}</td>
    <td>
        @if ($action->status === 'proposed')
            <span class="pill proposed">proposed</span>
        @elseif ($action->status === 'executed' && ! $action->reversible)
            <span class="pill blocked">executed · irreversible</span>
        @elseif ($action->status === 'executed')
            <span class="pill executed">executed · reversible</span>
        @else
            <span class="pill undone">undone</span>
        @endif
    </td>
    <td class="row">
        @if ($action->status !== 'executed')
            <form class="inline" method="POST" action="{{ route('actions.execute', $action->id) }}">
                @csrf
                <button type="submit" class="button secondary">Execute</button>
            </form>
        @endif

        @if ($action->status === 'executed')
            <a class="button {{ $action->reversible ? 'accent' : 'secondary' }}"
               href="{{ route('actions.confirm', $action->id) }}">
                {{ $action->reversible ? 'Undo' : 'Why not undoable' }}
            </a>
        @endif

        <form class="inline" method="POST" action="{{ route('actions.destroy', $action->id) }}">
            @csrf
            <button type="submit" class="button danger"
                    onclick="return confirm('Delete action #{{ $action->id }} and its audit events?')">Delete</button>
        </form>
    </td>
</tr>
