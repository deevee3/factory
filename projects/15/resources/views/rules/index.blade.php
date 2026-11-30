@extends('layouts.app')

@section('title', 'Rules')

@section('content')
    <div class="card">
        <h1>Rules</h1>
        <p class="muted">
            {{ config('theme.name') }} runs these against the calendar, inbox, and task rows already in
            your database. Toggle a rule off to stop its suggestions; edit the keywords or the time
            window to change what it looks for.
        </p>
    </div>

    @foreach ($rules as $rule)
        <div class="card">
            <p>
                <strong>{{ $rule->name }}</strong>
                <span class="badge {{ $rule->enabled ? 'accepted' : 'ignored' }}">{{ $rule->enabled ? 'on' : 'off' }}</span>
                <span class="muted mono">{{ $rule->signal }} · score {{ $rule->score }} · {{ implode(', ', $rule->keyword_map['sources'] ?? []) }}</span>
            </p>
            <p>{{ $rule->suggestion }}</p>
            <p class="muted mono">
                keywords: {{ implode(', ', $rule->keyword_map['any_of'] ?? []) }}
                · all of: {{ implode(', ', $rule->keyword_map['all_of'] ?? []) ?: 'none' }}
                · within {{ $rule->keyword_map['within_hours'] ?? 'any time' }} h
                · after accept: {{ $rule->status_after_accept }}
            </p>

            <div class="row" style="margin-top: 10px;">
                <form class="inline" method="POST" action="{{ route('rules.toggle', $rule) }}">
                    @csrf
                    <button type="submit" class="button secondary">{{ $rule->enabled ? 'Turn off' : 'Turn on' }}</button>
                </form>
            </div>

            <form method="POST" action="{{ route('rules.update', $rule) }}">
                @csrf
                <label for="name-{{ $rule->id }}">Rule name</label>
                <input type="text" id="name-{{ $rule->id }}" name="name" value="{{ $rule->name }}">
                <label for="score-{{ $rule->id }}">Score</label>
                <input type="number" id="score-{{ $rule->id }}" name="score" value="{{ $rule->score }}" min="1" max="10">
                <label for="keywords-{{ $rule->id }}">Keywords (comma separated, any of)</label>
                <input type="text" id="keywords-{{ $rule->id }}" name="keywords" value="{{ implode(', ', $rule->keyword_map['any_of'] ?? []) }}">
                <label for="within_hours-{{ $rule->id }}">Within how many hours</label>
                <input type="number" id="within_hours-{{ $rule->id }}" name="within_hours" value="{{ $rule->keyword_map['within_hours'] ?? 24 }}" min="1" max="168">
                <label for="suggestion-{{ $rule->id }}">Suggested action</label>
                <input type="text" id="suggestion-{{ $rule->id }}" name="suggestion" value="{{ $rule->suggestion }}">
                <div class="row" style="margin-top: 10px;">
                    <button type="submit" class="button">Save rule</button>
                </div>
            </form>
        </div>
    @endforeach
@endsection
