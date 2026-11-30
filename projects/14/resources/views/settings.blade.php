@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h2>Account</h2>
        <p>{{ $user->name }} — {{ $user->email }}</p>
        <p class="muted">Your email is managed by Albert Pass. There is no local password. WorkOS id: <code>{{ $user->workos_user_id }}</code></p>
        @if ($user->isCurator())
            <p class="muted">Curator role: you can answer the queue and edit the library.</p>
        @endif
    </div>

    <div class="card">
        <h2>Taste profile</h2>
        <p class="muted">Saved to <code>recommender_profiles</code> and used as the default for a new ask. The app never learns preferences from ratings.</p>
        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <label for="name">Display name</label>
            <input type="text" id="name" name="name" value="{{ $user->name }}">

            <label for="taste_tags">Taste tags</label>
            <input type="text" id="taste_tags" name="taste_tags" value="{{ $profile->taste_tags }}" placeholder="Comfort food, Date night">
            <div class="tag-list">
                @foreach ($tags as $tag)
                    <span class="badge">{{ $tag->name }}</span>
                @endforeach
            </div>

            <label for="dietary_need">Dietary need</label>
            <input type="text" id="dietary_need" name="dietary_need" value="{{ $profile->dietary_need }}">

            <label for="budget_preference">Budget preference</label>
            <input type="text" id="budget_preference" name="budget_preference" value="{{ $profile->budget_preference }}">

            <label for="city">Saved city</label>
            <input type="text" id="city" name="city" value="{{ $profile->city }}">

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button accent">Save profile</button>
                <a class="button secondary" href="{{ route('dashboard') }}">Back to dashboard</a>
            </div>
        </form>
    </div>
@endsection
