@extends('layouts.app')

@section('title', 'Discovery draw')

@section('content')
    <div class="card">
        <h2>Five cards you were not looking for</h2>
        <p class="muted">
            Prompt: {{ $draw->prompt !== '' ? $draw->prompt : '(blank)' }}
            — drawn {{ $draw->created_at->toDateTimeString() }}
        </p>
        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('draw', ['prompt' => $draw->prompt]) }}">Next draw</a>
            <a class="button secondary" href="{{ route('history') }}">Draw history</a>
            <a class="button secondary" href="{{ route('dashboard') }}">Dashboard</a>
        </div>
    </div>

    <div class="deck">
        @foreach ($cards as $card)
            <div class="deck-card">
                <span class="tag">{{ $card->category }}</span>
                <h3>{{ $card->item?->title }}</h3>
                <p>{{ $card->item?->description }}</p>
                <p class="muted">{{ $card->item?->why_unexpected }}</p>

                <div class="row" style="margin-top: 12px;">
                    <form class="inline" method="POST" action="{{ route('draws.react', $draw->id) }}">
                        @csrf
                        <input type="hidden" name="item_id" value="{{ $card->item_id }}">
                        <button type="submit" class="button secondary" name="reaction" value="interesting">Interesting</button>
                    </form>
                    <form class="inline" method="POST" action="{{ route('draws.react', $draw->id) }}">
                        @csrf
                        <input type="hidden" name="item_id" value="{{ $card->item_id }}">
                        <button type="submit" class="button secondary" name="reaction" value="not_for_me">Not for me</button>
                    </form>
                    <form class="inline" method="POST" action="{{ route('draws.react', $draw->id) }}">
                        @csrf
                        <input type="hidden" name="item_id" value="{{ $card->item_id }}">
                        <button type="submit" class="button accent" name="reaction" value="save">
                            {{ in_array($card->item_id, $savedItemIds) ? 'Saved' : 'Save' }}
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    <p class="muted">
        Every reaction is stored in the shared database and changes the weights for
        the next draw. Saved and rejected categories appear less often, not more.
    </p>
@endsection
