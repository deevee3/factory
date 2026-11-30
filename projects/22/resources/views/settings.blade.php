@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h2>Account</h2>
        <p class="muted">Identity comes from WorkOS (Albert Pass). This page only stores what the app needs: your default neighborhood, goal, and email.</p>
        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ $user->name }}">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ $user->email }}">
            <label for="neighborhood">Default neighborhood</label>
            <select id="neighborhood" name="default_neighborhood">
                <option value="">Any neighborhood</option>
                @foreach ($neighborhoods as $name)
                    <option value="{{ $name }}" {{ $user->default_neighborhood === $name ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>
            <label for="goal">Default goal keyword</label>
            <select id="goal" name="default_goal">
                <option value="">Any goal</option>
                @foreach ($goals as $keyword)
                    <option value="{{ $keyword }}" {{ $user->default_goal === $keyword ? 'selected' : '' }}>{{ $keyword }}</option>
                @endforeach
            </select>
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Save</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>The Cincinnati pack</h2>
        @if ($user->promo_unlocked)
            <p><span class="badge">Unlocked</span> The 30-action Cincinnati pack is open on your dashboard.</p>
        @else
            <p class="muted">Enter a promo code to unlock the 30-action Cincinnati pack.</p>
            <form method="POST" action="{{ route('settings.unlock') }}">
                @csrf
                <label for="promo_code">Promo code</label>
                <input type="text" id="promo_code" name="promo_code" placeholder="CINCINNATI30">
                <div class="row" style="margin-top: 12px;">
                    <button type="submit" class="button">Unlock pack</button>
                </div>
            </form>
        @endif
    </div>
@endsection
