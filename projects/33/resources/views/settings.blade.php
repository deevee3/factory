@extends('layouts.app')

@section('title', 'Account')

@section('content')
    <h1>Account</h1>
    <p class="muted">Identity comes from WorkOS (Albert Pass). There is no local password.</p>

    <div class="card">
        <h2>Profile</h2>
        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <label for="name">Display name</label>
            <input type="text" id="name" name="name" value="{{ $user->name }}">

            <label for="email">Email (managed in WorkOS)</label>
            <input type="email" id="email" value="{{ $user->email }}" readonly>

            <p class="muted">WorkOS user id: <span class="mono">{{ $user->workos_id }}</span></p>

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Plan</h2>
        <p><span class="badge paid">{{ $plan }}</span></p>
        <p class="muted">Saved calculations: <span class="number">{{ $calculationCount }}</span>.
            Template pack: {{ $user->paidOrder('template_pack') ? 'unlocked' : 'not purchased' }}.
            Rate review: {{ $user->activeReview() ? $user->activeReview()->status : 'not booked' }}.</p>
        <div class="row" style="margin-top: 10px;">
            <a class="button secondary" href="{{ route('billing') }}">Billing and order history</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="button secondary">Log out</button>
        </form>
    </div>
@endsection
