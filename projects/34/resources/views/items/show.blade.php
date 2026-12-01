@extends('layouts.app')

@section('title', $item->name)

@section('content')
    <div class="card">
        <h1>{{ $item->name }}</h1>
        <p class="meta">
            <span>Score <span class="number">{{ $analysis['score'] }}</span></span>
            <span class="badge {{ $analysis['band'] }}">{{ $analysis['band_label'] }}</span>
            <span>Source: {{ $item->source_type }}</span>
        </p>

        <h2>Why it is flagged</h2>
        @if ($analysis['flags'] === [])
            <p class="muted">No flags matched this item.</p>
        @else
            <ul>
                @foreach ($analysis['flags'] as $flag)
                    <li>{{ $flag }}</li>
                @endforeach
            </ul>
        @endif

        <p>{{ $analysis['concern_text'] }}</p>

        <h2>Try this swap</h2>
        <p>{{ $item->safer_swap }}</p>

        @auth
            <div class="row" style="margin-top: 14px;">
                @if ($saved)
                    <span class="badge done">Saved</span>
                @else
                    <form method="POST" action="{{ route('items.save', $item) }}">
                        @csrf
                        <button type="submit" class="button secondary">Save</button>
                    </form>
                @endif

                <form method="POST" action="{{ route('items.swap', $item) }}">
                    @csrf
                    <input type="date" name="start_date" value="{{ now()->toDateString() }}">
                    <input type="text" name="swap_text" value="{{ $item->safer_swap }}" style="max-width: 260px;">
                    <button type="submit" class="button">Try swap</button>
                </form>
            </div>
        @else
            <p class="note"><a href="{{ route('login') }}">Sign in with Albert Pass</a> to save this item or try a swap.</p>
        @endauth
    </div>
@endsection
