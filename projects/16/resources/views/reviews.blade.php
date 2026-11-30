@extends('layouts.app')

@section('title', 'Review requests')

@section('content')
    <div class="card">
        <h1>Quarterly review requests</h1>
        <p class="muted">
            Anyone can request a review. Paying users get the full owner notes, and the co-op owner
            writes them here — they then show up in your season logbook.
        </p>

        <form method="POST" action="{{ route('reviews.store') }}" style="margin-top: 12px;">
            @csrf
            <button type="submit" class="button">Request a quarterly review</button>
        </form>
    </div>

    <div class="card">
        <h2>Requests</h2>
        @if ($reviews->isEmpty())
            <p class="muted">No review requests yet.</p>
        @else
            <table>
                <thead><tr><th>#</th><th>Requested</th><th>Status</th><th>Owner note</th></tr></thead>
                <tbody>
                    @foreach ($reviews as $review)
                        <tr>
                            <td>{{ $review->id }}</td>
                            <td>{{ $review->requested_at?->format('Y-m-d') }}</td>
                            <td><span class="badge {{ $review->status === 'completed' ? 'fixed' : 'open' }}">{{ $review->status }}</span></td>
                            <td>
                                @if ($review->owner_note)
                                    {{ $review->owner_note }}
                                    <span class="muted">(reviewed {{ $review->reviewed_at?->format('Y-m-d') }})</span>
                                @else
                                    <span class="muted">
                                        {{ $isPaid ? 'Waiting for the co-op owner.' : 'Owner notes are shown to paying members.' }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if ($isAdmin)
        <div class="card">
            <h2>Owner note</h2>
            <p class="muted">Project owner/admin: add the note for a request.</p>
            <form method="POST" action="{{ route('reviews.note') }}">
                @csrf
                <label for="review_id">Request</label>
                <select id="review_id" name="review_id" required>
                    @foreach ($reviews as $review)
                        <option value="{{ $review->id }}">#{{ $review->id }} — {{ $review->user?->display_name }}</option>
                    @endforeach
                </select>
                <label for="owner_note">Note</label>
                <textarea id="owner_note" name="owner_note" rows="4" required></textarea>
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="completed" selected>Completed</option>
                    <option value="open">Open</option>
                </select>
                <div class="row" style="margin-top: 12px;">
                    <button type="submit" class="button">Save note</button>
                </div>
            </form>
        </div>
    @endif
@endsection
