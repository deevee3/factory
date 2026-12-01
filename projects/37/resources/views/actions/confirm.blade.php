@extends('layouts.app')

@section('title', 'Undo confirmation')

@section('content')
    <h1>Undo confirmation — action #{{ $action->id }}</h1>
    <p class="muted">{{ $action->intent }} on {{ $action->target }} ({{ $action->action_type }})</p>

    <div class="card">
        <h2>Effect preview</h2>
        @forelse ($action->effects as $effect)
            <p class="mono">{{ $effect->effect_type }} · {{ $effect->state }}</p>
            <p class="muted">{{ $effect->payload['description'] }} on {{ $effect->payload['target'] }}</p>
        @empty
            <p class="muted">No effect recorded.</p>
        @endforelse

        <h2>Undo reason</h2>
        <p>
            <span class="pill {{ $action->reversible ? 'undone' : 'blocked' }}">
                {{ $action->reversible ? 'reversible' : 'irreversible' }}
            </span>
        </p>
        <p>{{ $rule['undo_behavior'] }}</p>
        <p class="muted">Rule source: {{ $rule['source'] }}</p>

        <div class="row" style="margin-top: 16px;">
            @if ($action->status !== 'executed')
                <form class="inline" method="POST" action="{{ route('actions.execute', $action->id) }}">
                    @csrf
                    <button type="submit" class="button">Execute</button>
                </form>
            @endif

            <form class="inline" method="POST" action="{{ route('actions.undo', $action->id) }}">
                @csrf
                <button type="submit" class="button accent" {{ $action->reversible ? '' : 'disabled' }}>
                    {{ $action->reversible ? 'Confirm undo' : 'Undo blocked' }}
                </button>
            </form>
            <a class="button secondary" href="{{ route('actions.show', $action->id) }}">Back to action</a>
        </div>
        <p class="muted">Undo is enabled only when the rule for this action type says the effect can be
            reversed. A blocked undo is recorded in the audit trail with its reason.</p>
    </div>
@endsection
