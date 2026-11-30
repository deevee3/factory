@extends('layouts.app')

@section('title', 'Edit suggestion')

@section('content')
    <div class="card suggestion">
        <h1>Edit suggestion</h1>
        <p class="muted mono">
            score {{ $suggestion->score }} · signal {{ $suggestion->signal }} ·
            rule {{ $suggestion->rule?->name ?? 'manual' }} · status {{ $suggestion->status }}
        </p>

        <form method="POST" action="{{ route('suggestions.update', $suggestion) }}">
            @csrf
            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="{{ $suggestion->title }}" required maxlength="255">

            <label for="body">Suggested action</label>
            <textarea id="body" name="body" required>{{ $suggestion->body }}</textarea>

            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Save changes</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Decide</h2>
        <div class="row">
            <form class="inline" method="POST" action="{{ route('suggestions.accept', $suggestion) }}">
                @csrf
                <button type="submit" class="button">Accept</button>
            </form>
            <form class="inline" method="POST" action="{{ route('suggestions.ignore', $suggestion) }}">
                @csrf
                <button type="submit" class="button secondary">Ignore</button>
            </form>
            <form class="inline" method="POST" action="{{ route('suggestions.snooze', $suggestion) }}">
                @csrf
                <input type="number" name="hours" value="4" min="1" max="168" style="max-width: 70px;">
                <button type="submit" class="button secondary">Snooze h</button>
            </form>
            <a class="button secondary" href="{{ route('suggestions.index') }}">Back</a>
        </div>
    </div>
@endsection
