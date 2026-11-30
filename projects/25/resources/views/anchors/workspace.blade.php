@extends('layouts.app')

@section('title', 'Anchor workspace')

@section('content')
    <div class="card">
        <h1>Anchor workspace — {{ $client->display_name }}</h1>
        <p class="muted">
            Name one thing that would make life feel settled: a routine, a place, a community connection,
            a storage system, or a financial habit.
        </p>
        <form method="POST" action="{{ route('anchors.store', $client) }}">
            @csrf
            <label for="anchor_text">Your anchor</label>
            <input type="text" id="anchor_text" name="anchor_text"
                   value="{{ $anchor?->anchor_text ?? '' }}" required maxlength="200">
            <label for="anchor_keyword">Anchor keyword (optional)</label>
            <input type="text" id="anchor_keyword" name="anchor_keyword" value="{{ $anchor?->anchor_keyword }}">
            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save anchor</button>
                <a class="button secondary" href="{{ route('clients.show', $client) }}">Back to home page</a>
            </div>
        </form>
    </div>

    @if ($anchor)
        <div class="card">
            <h2>Generated action</h2>
            <p>Anchor: “{{ $anchor->anchor_text }}”</p>
            <p>Next action: “{{ $action?->action_text }}”</p>
        </div>
    @endif

    <div class="card">
        <h2>The rule table this org uses</h2>
        <table>
            <thead>
                <tr>
                    <th>Anchor keyword</th>
                    <th>Next action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rules as $rule)
                    <tr>
                        <td>{{ $rule->keyword }}</td>
                        <td>{{ $rule->next_action }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="muted">If no keyword matches, the default rule applies.</p>
    </div>
@endsection
