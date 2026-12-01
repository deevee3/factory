@extends('layouts.app')

@section('title', 'Finish-a-book pack')

@section('content')
    <div class="card">
        <h2>Finish-a-book pack — $19, one-time</h2>
        <p>Seven days of templates that build a 25-minute habit: chapter sessions, one article, one longer podcast, a review day, and a final session you export.</p>
        <p class="muted">
            @if ($purchase)
                Latest purchase: <strong>{{ $purchase->status }}</strong>
                @if ($purchase->purchased_at)
                    · {{ $purchase->purchased_at->toDateString() }}
                @endif
                @if ($purchase->refunded_at)
                    · refunded {{ $purchase->refunded_at->toDateString() }}
                @endif
            @else
                No pack purchase yet.
            @endif
        </p>
        <div class="row" style="margin-top: 12px;">
            <a class="button ember" href="{{ route('billing') }}">Buy the pack</a>
        </div>
    </div>

    @if ($user->hasPack())
        <div class="card">
            <h2>Your pack templates</h2>
            <table>
                <thead>
                    <tr>
                        <th>Day</th>
                        <th>Item</th>
                        <th>Length</th>
                        <th>Action</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($packItems as $item)
                        <tr>
                            <td>{{ $item->day }}</td>
                            <td>{{ $item->title }} <span class="muted">({{ $item->type }})</span></td>
                            <td>{{ $item->duration_minutes }} min</td>
                            <td>{{ $item->action }}<br><span class="muted">{{ $item->instructions }}</span></td>
                            <td>
                                <form class="inline" method="POST" action="{{ route('pack.start', $item) }}">
                                    @csrf
                                    <button type="submit" class="button moss">Start this template</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="card">
            <h2>Templates unlock after payment</h2>
            <p class="muted">The seven day-by-day templates are hidden until Stripe marks the purchase as paid. Sessions, history and settings work without the pack.</p>
        </div>
    @endif
@endsection
