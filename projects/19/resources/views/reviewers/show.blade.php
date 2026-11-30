@extends('layouts.app')

@section('title', 'Reviewer profile')

@section('content')
    <div class="card">
        <h1>{{ $reviewer->name }}</h1>
        <p class="meta">
            <span>{{ $reviewer->role }}</span>
            <span>{{ $reviewer->email }}</span>
            <span class="badge {{ $reviewer->active ? 'paid' : 'unpaid' }}">{{ $reviewer->active ? 'active' : 'deactivated' }}</span>
        </p>
    </div>

    <div class="card">
        <h2>Availability</h2>
        <p>Max deliverables: {{ $availability?->max_deliverables ?? 'not set' }}</p>
        <p>Active hours: {{ $availability?->active_hours ?? 'not set' }}</p>

        @if (auth()->user()->isAdmin())
            <form method="POST" action="{{ route('reviewers.availability', $reviewer) }}">
                @csrf
                <label for="max_deliverables">Maximum deliverables</label>
                <input type="number" id="max_deliverables" name="max_deliverables" value="{{ old('max_deliverables', $availability?->max_deliverables ?? 3) }}" min="1" max="50">

                <label for="active_hours">Active hours</label>
                <input type="text" id="active_hours" name="active_hours" value="{{ old('active_hours', $availability?->active_hours ?? 'Mon-Fri 09:00-17:00') }}">

                <div class="row" style="margin-top: 12px;">
                    <button type="submit" class="button">Update availability</button>
                </div>
            </form>
        @endif
    </div>

    <div class="card seal">
        <h2>Sign-off history</h2>
        @if ($history->isEmpty())
            <p class="muted">{{ $reviewer->name }} has not signed off a deliverable yet.</p>
        @else
            <table>
                <thead><tr><th>Deliverable</th><th>Liability statement</th><th>Signed</th></tr></thead>
                <tbody>
                    @foreach ($history as $review)
                        <tr>
                            <td><a href="{{ route('deliverables.show', $review->deliverable_id) }}">{{ $review->deliverable?->title ?? 'deliverable' }}</a></td>
                            <td>{{ $review->liability_statement }}</td>
                            <td>{{ $review->signed_at?->toDateString() ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Current queue</h2>
        @if ($queue->isEmpty())
            <p class="muted">No deliverables waiting on {{ $reviewer->name }}.</p>
        @else
            <ul>
                @foreach ($queue as $deliverable)
                    <li><a href="{{ route('deliverables.show', $deliverable) }}">{{ $deliverable->title }}</a> ({{ $deliverable->status }})</li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
