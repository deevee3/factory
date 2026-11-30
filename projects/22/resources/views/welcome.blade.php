@extends('layouts.app')

@section('title', 'Return to the physical')

@section('content')
    <div class="card">
        <h1 class="stamp">{{ config('theme.name') }}</h1>
        <p>{{ config('theme.tagline') }}</p>
        <p class="muted">Screens fill with slop. This one points at a street, a porch, a hardware store — one real action in a Cincinnati neighborhood, today.</p>
    </div>

    <div class="card">
        <h2>One action, right now</h2>
        @if ($sample)
            <p><strong>{{ $sample->action_text }}</strong></p>
            <p class="muted">{{ $sample->neighborhood }} · near {{ $sample->nearby_place }} · proof: {{ $sample->proof_type }}</p>
        @else
            <p class="muted">No actions are seeded yet. Run <code>php artisan migrate</code> to load the day-one Cincinnati actions.</p>
        @endif

        <form method="GET" action="{{ route('home') }}" class="row" style="margin-top: 14px;">
            <label for="neighborhood">Neighborhood</label>
            <select id="neighborhood" name="neighborhood">
                <option value="">Any neighborhood</option>
                @foreach ($neighborhoods as $name)
                    <option value="{{ $name }}" {{ $neighborhood === $name ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>

            <label for="goal">Goal</label>
            <select id="goal" name="goal">
                <option value="">Any goal</option>
                @foreach ($goals as $keyword)
                    <option value="{{ $keyword }}" {{ $goal === $keyword ? 'selected' : '' }}>{{ $keyword }}</option>
                @endforeach
            </select>

            <button type="submit" class="button secondary">Look</button>
        </form>
        <p class="muted">You can look without signing in. Progress, proof, and listings are saved only after sign-in.</p>
    </div>

    <div class="card">
        <h2>Who can be featured</h2>
        <p>A local business can put its own action in the feed for $25 a month, featured for one week. The Cincinnati 30-action pack is $5.</p>
        <div class="row" style="margin-top: 14px;">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Go to my dashboard</a>
            @else
                <a class="button" href="{{ route('login') }}">Sign in</a>
            @endauth
            <a class="button secondary" href="{{ route('listing') }}">Start a business listing</a>
        </div>
    </div>
@endsection
