@extends('layouts.app')

@section('title', 'Saved items')

@section('content')
    <h1>Your saved items</h1>

    @if ($saves->count())
        @foreach ($saves as $save)
            <div class="card">
                <h2><a href="{{ route('items.show', $save->item) }}">{{ $save->item->name }}</a></h2>
                <p class="muted">{{ $save->item->location }} · saved {{ $save->created_at->toDateString() }}</p>
                <form method="POST" action="{{ route('saved.remove', $save) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="button danger">Remove</button>
                </form>
            </div>
        @endforeach
    @else
        <div class="card">
            <p>Nothing saved yet.</p>
            <p class="muted"><a href="{{ route('directory') }}">Open the directory</a> and hit Save on an item.</p>
        </div>
    @endif
@endsection
