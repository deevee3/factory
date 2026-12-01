@extends('layouts.app')

@section('title', 'Review queue')

@section('content')
    <div class="card">
        <h1>Income experiment review queue</h1>
        <p class="muted">Staff only. Allowlisted WorkOS emails (stored in
            <code>second_act_app_settings</code>): {{ implode(', ', $staff) }}</p>
    </div>

    <div class="card">
        <h2>Pending ({{ $pending->count() }})</h2>
        @if ($pending->isEmpty())
            <p class="muted">Nothing waiting.</p>
        @else
            @foreach ($pending as $review)
                <div style="margin-bottom: 14px;">
                    <strong>#{{ $review->id }}</strong> — {{ $review->user?->name }} ({{ $review->user?->email }}),
                    submitted {{ $review->created_at->toDateString() }}
                    <p>{{ $review->experiment_text }}</p>
                    <form method="POST" action="{{ route('admin.review.note', $review) }}">
                        @csrf
                        <label for="note-{{ $review->id }}">Note</label>
                        <input type="text" id="note-{{ $review->id }}" name="note" value="{{ old('note') }}">
                        <div class="row" style="margin-top: 8px;">
                            <button type="submit" class="button secondary">Add note</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('admin.review.complete', $review) }}">
                        @csrf
                        <label for="final-{{ $review->id }}">Final note (optional)</label>
                        <input type="text" id="final-{{ $review->id }}" name="note" value="{{ old('note') }}">
                        <div class="row" style="margin-top: 8px;">
                            <button type="submit" class="button">Mark reviewed</button>
                        </div>
                    </form>
                </div>
            @endforeach
        @endif
    </div>

    <div class="card">
        <h2>Reviewed ({{ $reviewed->count() }})</h2>
        @foreach ($reviewed as $review)
            <p>#{{ $review->id }} — {{ $review->user?->name }} ·
                {{ $review->reviewed_at?->toDateString() }} ·
                {{ $review->admin_notes ?: 'no notes' }}</p>
        @endforeach
    </div>
@endsection
