@extends('layouts.app')

@section('title', 'Review queue')

@section('content')
    <div class="card">
        <h1>Review queue</h1>
        <p class="muted">Paid review requests, the artifact each one is about, and its status.</p>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr><th>Requested by</th><th>Artifact</th><th>Status</th><th>Scheduled</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($reviews as $review)
                    <tr>
                        <td>{{ $review->user->display_name ?: $review->user->email }}</td>
                        <td>{{ $review->artifact->title }}</td>
                        <td><span class="badge {{ $review->status }}">{{ $review->status }}</span></td>
                        <td>{{ $review->scheduled_at ? $review->scheduled_at->format('Y-m-d') : 'not scheduled' }}</td>
                        <td>
                            @if ($review->status === 'pending')
                                <form class="inline" method="POST" action="{{ route('review-queue.accept', $review) }}">
                                    @csrf
                                    <button type="submit" class="button secondary">Accept</button>
                                </form>
                            @elseif ($review->status === 'accepted')
                                <form class="inline" method="POST" action="{{ route('review-queue.complete', $review) }}">
                                    @csrf
                                    <button type="submit" class="button success">Mark complete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td colspan="5">
                            <form method="POST" action="{{ route('review-queue.note', $review) }}">
                                @csrf
                                <label for="note-{{ $review->id }}">Reviewer note</label>
                                <input type="text" id="note-{{ $review->id }}" name="note" placeholder="What the artifact still needs">
                                <div class="row" style="margin-top: 8px;">
                                    <button type="submit" class="button secondary">Add note</button>
                                </div>
                                @if ($review->staffNotes)
                                    <ul class="muted">
                                        @foreach ($review->staffNotes as $note)
                                            <li>{{ $note->note }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="muted">No review requests in the queue.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
