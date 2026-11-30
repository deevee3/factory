@extends('layouts.app')

@section('title', 'Rules')

@section('content')
    <div class="card">
        <h2>Words this app does not allow</h2>
        <p class="muted">The copy review uses these rules. Add or delete a rule here, and the editor uses it right away.</p>
        <ul class="list">
            @foreach ($banned as $rule)
                <li>
                    {{ $rule->word }}
                    @auth
                        <form class="inline" method="POST" action="{{ route('rules.delete', $rule->id) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="button danger">Delete</button>
                        </form>
                    @endauth
                </li>
            @endforeach
        </ul>
    </div>

    <div class="card">
        <h2>Words that are allowed</h2>
        <ul class="list">
            @foreach ($allowed as $rule)
                <li>
                    {{ $rule->word }}
                    @auth
                        <form class="inline" method="POST" action="{{ route('rules.delete', $rule->id) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="button danger">Delete</button>
                        </form>
                    @endauth
                </li>
            @endforeach
        </ul>
    </div>

    @auth
        <div class="card">
            <h2>Add a rule</h2>
            <form method="POST" action="{{ route('rules.store') }}">
                @csrf
                <input type="hidden" name="type" value="banned">
                <label for="word-banned">Banned word</label>
                <input type="text" id="word-banned" name="word" value="{{ old('word') }}" required>
                <div class="row">
                    <button type="submit" class="button">Add banned word</button>
                </div>
            </form>
            <form method="POST" action="{{ route('rules.store') }}">
                @csrf
                <input type="hidden" name="type" value="allowed">
                <label for="word-allowed">Allowed word</label>
                <input type="text" id="word-allowed" name="word" value="{{ old('word') }}" required>
                <div class="row">
                    <button type="submit" class="button secondary">Add allowed word</button>
                </div>
            </form>
        </div>
    @else
        <p class="muted">Sign in to add or delete rules.</p>
    @endauth
@endsection
