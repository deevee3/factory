@extends('layouts.app')

@section('title', 'Care notes')

@section('content')
    <div class="card">
        <h2>Add a note</h2>
        <form method="POST" action="{{ route('notes.store') }}">
            @csrf
            <label for="body">What happened</label>
            <textarea id="body" name="body" rows="4" required>{{ old('body') }}</textarea>
            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save note</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Care notes</h2>
        @if ($notes->isEmpty())
            <p class="muted">No notes yet.</p>
        @else
            <ul class="care-list">
                @foreach ($notes as $note)
                    <li>
                        {{ $note->body }}
                        <span class="muted"> — {{ $note->created_at->toDateString() }}</span>
                        <div class="row" style="margin-top: 6px;">
                            <form class="inline" method="POST" action="{{ route('notes.destroy', $note) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="button danger">Remove</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
