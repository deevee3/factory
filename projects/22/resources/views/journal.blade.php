@extends('layouts.app')

@section('title', 'Action journal')

@section('content')
    <div class="card">
        <h2>Journal</h2>
        <p class="muted">Everything you have done, straight from the shared database.</p>
    </div>

    @if ($entries->isEmpty())
        <div class="card">
            <p class="muted">No completed actions yet. Pick one on the dashboard and mark it done.</p>
        </div>
    @else
        @foreach ($entries as $entry)
            <div class="card">
                <h2>{{ $entry->text() }}</h2>
                <p class="muted">
                    {{ $entry->neighborhood() }} ·
                    proof: {{ $entry->proof_type }} ·
                    completed {{ $entry->completed_at ? $entry->completed_at->format('M j, Y H:i') : '' }}
                </p>
                @if ($entry->proof_note)
                    <p>{{ $entry->proof_note }}</p>
                @endif
                @if ($entry->proof_photo_path)
                    <p><a href="{{ route('journal.photo', $entry->id) }}">View the proof photo</a></p>
                @endif

                <form method="POST" action="{{ route('journal.proof', $entry->id) }}" enctype="multipart/form-data">
                    @csrf
                    <label for="proof_note_{{ $entry->id }}">Add proof</label>
                    <input type="text" id="proof_note_{{ $entry->id }}" name="proof_note" placeholder="A note about what you did">
                    <label for="proof_photo_{{ $entry->id }}">Photo (optional)</label>
                    <input type="file" id="proof_photo_{{ $entry->id }}" name="proof_photo" accept="image/*">
                    <div class="row" style="margin-top: 10px;">
                        <button type="submit" class="button">Save proof</button>
                    </div>
                </form>
            </div>
        @endforeach
    @endif
@endsection
