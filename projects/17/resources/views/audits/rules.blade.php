@extends('layouts.app')

@section('title', 'Rules editor')

@section('content')
    <div class="card">
        <h2>Rules for “{{ $audit->name }}”</h2>
        <p class="muted">
            <a href="{{ route('audits.show', $audit) }}">Back to the workspace</a>
            · <a href="{{ route('audits.preview', $audit) }}">Assistant preview</a>
        </p>
        <p>A rule says: if the task contains this keyword, the assistant may use this personal detail —
            and these are the exact replies it gives. Nothing is inferred; you write the rule.</p>

        <form method="POST" action="{{ route('audits.rules.store', $audit) }}">
            @csrf

            <label for="keyword">Keyword</label>
            <input type="text" id="keyword" name="keyword" value="{{ old('keyword') }}" required>

            <label for="detail">Personal detail</label>
            <input type="text" id="detail" name="detail" value="{{ old('detail') }}" required>

            <label for="reply_ask">Reply after “Ask me”</label>
            <input type="text" id="reply_ask" name="reply_ask" value="{{ old('reply_ask') }}" required>

            <label for="reply_why">Reply after “Why did you use this?”</label>
            <input type="text" id="reply_why" name="reply_why" value="{{ old('reply_why') }}" required>

            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Add rule</button>
            </div>

            <p class="muted">Adding a new rule needs the Audit Pilot or Team Audit plan. The sample rule
                every audit starts with can be edited on any plan.</p>
        </form>
    </div>

    @foreach ($rules as $rule)
        <div class="card">
            <h2>“{{ $rule->keyword }}” → “{{ $rule->detail }}”</h2>
            <p class="trace">Ask me: {{ $rule->reply_ask }}</p>
            <p class="trace">Why: {{ $rule->reply_why }}</p>

            <form method="POST" action="{{ route('rules.update', $rule) }}">
                @csrf
                @method('PUT')

                <label for="keyword-{{ $rule->id }}">Keyword</label>
                <input type="text" id="keyword-{{ $rule->id }}" name="keyword" value="{{ old('keyword', $rule->keyword) }}" required>

                <label for="detail-{{ $rule->id }}">Personal detail</label>
                <input type="text" id="detail-{{ $rule->id }}" name="detail" value="{{ old('detail', $rule->detail) }}" required>

                <label for="reply_ask-{{ $rule->id }}">Reply after “Ask me”</label>
                <input type="text" id="reply_ask-{{ $rule->id }}" name="reply_ask" value="{{ old('reply_ask', $rule->reply_ask) }}" required>

                <label for="reply_why-{{ $rule->id }}">Reply after “Why did you use this?”</label>
                <input type="text" id="reply_why-{{ $rule->id }}" name="reply_why" value="{{ old('reply_why', $rule->reply_why) }}" required>

                <div class="row" style="margin-top: 12px;">
                    <button type="submit" class="button">Save rule</button>
                </div>
            </form>

            <form class="inline" method="POST" action="{{ route('rules.delete', $rule) }}"
                  onsubmit="return confirm('Delete this rule and remove its detail from the audit?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="button danger">Delete rule</button>
            </form>
        </div>
    @endforeach

    @if (! $rules->count())
        <div class="card">
            <p class="muted">No rules in this audit yet. Add one above.</p>
        </div>
    @endif
@endsection
