@extends('layouts.app')

@section('title', 'Review queue')

@section('content')
    <h1>Review queue</h1>
    <p class="muted">Paid bookings from <span class="mono">toolrank_reviews</span>. Set the status,
        add notes, and the dashboard and billing pages pick it up.</p>

    @if ($reviews->count())
        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Freelancer</th>
                        <th>Slot</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reviews as $review)
                        <tr>
                            <td class="number">{{ $review->id }}</td>
                            <td>{{ $review->user->email }}</td>
                            <td class="mono">{{ $review->slot ? $review->slot->date->format('Y-m-d').' '.$review->slot->time : '—' }}</td>
                            <td class="number">${{ number_format($review->order?->amount ?? 0, 2) }}</td>
                            <td>
                                <form method="POST" action="{{ route('review.queue.status', $review->id) }}">
                                    @csrf
                                    <select name="status">
                                        @foreach (\App\Models\Review::STATUSES as $status)
                                            <option value="{{ $status }}" {{ $review->status === $status ? 'selected' : '' }}>{{ $status }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="notes" value="{{ $review->notes }}" placeholder="Note for this review">
                                    <button type="submit" class="button">Save status</button>
                                </form>
                            </td>
                            <td class="muted">{{ $review->notes }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="card">
            <p class="muted">No rate review bookings yet. A booking appears here when a Stripe
                order for the rate review is paid.</p>
        </div>
    @endif
@endsection
