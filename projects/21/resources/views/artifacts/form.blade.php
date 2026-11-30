@extends('layouts.app')

@section('title', $artifact ? 'Edit artifact' : 'Submit an artifact')

@section('content')
    <div class="card">
        <h2>{{ $artifact ? 'Edit the artifact' : 'Submit an artifact' }}</h2>
        <p class="muted">Write what you actually did. The score is computed from these fields against the stored rules — claiming "one-of-one" or "no templates" counts because the app keeps the evidence.</p>

        <form method="POST" action="{{ $artifact ? route('artifacts.update', $artifact) : route('artifacts.store') }}">
            @csrf
            @if ($artifact)
                @method('PUT')
            @endif

            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="{{ old('title', $artifact?->title) }}" required>

            <label for="description">What it is</label>
            <textarea id="description" name="description" rows="4">{{ old('description', $artifact?->description) }}</textarea>

            <label for="creator_name">Creator name</label>
            <input type="text" id="creator_name" name="creator_name" value="{{ old('creator_name', $creator?->name) }}" required>

            <label for="situation">Situation — where and why it was made</label>
            <textarea id="situation" name="situation" rows="3">{{ old('situation', $creator?->situation) }}</textarea>

            <label for="imperfections">Visible imperfections</label>
            <textarea id="imperfections" name="imperfections" rows="3" placeholder="uneven line, ink bleed, margin note">{{ old('imperfections', $artifact?->signals->firstWhere('signal_type', 'visible_imperfection')?->evidence_text) }}</textarea>

            <label for="process_notes">Process notes — time, drafts, templates</label>
            <textarea id="process_notes" name="process_notes" rows="3" placeholder="12 minutes, three drafts, no templates">{{ old('process_notes', $artifact?->signals->firstWhere('signal_type', 'process_notes')?->evidence_text) }}</textarea>

            <label for="scarcity">Scarcity</label>
            <input type="text" id="scarcity" name="scarcity" value="{{ old('scarcity', $artifact?->signals->firstWhere('signal_type', 'scarcity')?->evidence_text) }}" placeholder="one-of-one">

            <label for="price">Price in dollars</label>
            <input type="number" id="price" name="price" min="1" value="{{ old('price', $artifact ? $artifact->price_cents / 100 : 150) }}" required>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">{{ $artifact ? 'Save and re-score' : 'File the artifact' }}</button>
                @if ($artifact)
                    <a class="button secondary" href="{{ route('artifacts.show', $artifact) }}">Cancel</a>
                @endif
            </div>
        </form>
    </div>
@endsection
