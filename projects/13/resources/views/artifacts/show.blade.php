@extends('layouts.app')

@section('title', 'Artifact')

@section('content')
    <div class="card">
        <h1>{{ $artifact->title }}</h1>
        <p>Status: <span class="badge {{ $artifact->status }}">{{ $artifact->status }}</span></p>
        <p class="muted">Type: {{ $artifact->type ?? 'not set' }}</p>
        @if ($artifact->description)
            <p>{{ $artifact->description }}</p>
        @endif
        @if ($artifact->url)
            <p><a href="{{ $artifact->url }}">{{ $artifact->url }}</a></p>
        @endif
    </div>

    <div class="card">
        <h2>Submit for review</h2>
        <p class="muted">A one-hour review costs $126 and is done by a person. Submission requires a paid review order.</p>

        <div class="row" style="margin-top: 12px;">
            @if ($reviewPaid)
                <form method="POST" action="{{ route('artifacts.review', $artifact) }}">
                    @csrf
                    <button type="submit" class="button">Submit for review</button>
                </form>
            @else
                <p class="muted">No paid review order yet, so this artifact cannot enter the queue.</p>
                <a class="button" href="{{ route('billing') }}">Pay for the review — $126</a>
            @endif
        </div>
    </div>
@endsection
