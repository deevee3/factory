@extends('layouts.app')

@section('title', 'Creator dashboard')

@section('content')
    <div class="card">
        <h2>Your artifacts</h2>
        @if ($creator)
            <p class="muted">Filed as {{ $creator->name }}{{ $creator->confirmed ? '' : ' (pending confirmation)' }}.</p>
        @else
            <p class="muted">You have not filed an artifact yet.</p>
        @endif
    </div>

    @foreach ($artifacts as $artifact)
        <div class="card">
            <h2><a href="{{ route('artifacts.show', $artifact) }}">{{ $artifact->title }}</a></h2>
            <div class="row">
                <span class="score">{{ $artifact->score()?->score ?? 0 }}</span>
                <span class="badge {{ $artifact->score()?->badgeClass() ?? 'none' }}">{{ $artifact->score()?->badge ?? 'Not enough proof' }}</span>
                <span class="muted">{{ $artifact->priceDollars() }} · {{ $artifact->status }}</span>
            </div>
            <div class="row" style="margin-top: 12px;">
                <a class="button secondary" href="{{ route('artifacts.edit', $artifact) }}">Edit</a>
                <a class="button secondary" href="{{ route('creator.orders', $artifact) }}">View orders</a>
                <form class="inline" method="POST" action="{{ route('artifacts.delete', $artifact) }}" onsubmit="return confirm('Remove this artifact? Its orders stay on the record.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="button danger">Delete</button>
                </form>
            </div>
        </div>
    @endforeach

    @if ($artifacts->isEmpty())
        <div class="card">
            <p>Nothing filed yet.</p>
            <div class="row"><a class="button" href="{{ route('artifacts.create') }}">Submit an artifact</a></div>
        </div>
    @endif
@endsection
