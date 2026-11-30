@extends('layouts.app')

@section('title', 'Join a room')

@section('content')
    <div class="card">
        <h2>Join with an invite code</h2>
        <p class="muted">Quiet Den has no room list and no search. You need a code from the host.</p>

        <form method="POST" action="{{ route('join.submit') }}">
            @csrf
            <label for="code">Invite code</label>
            <input type="text" id="code" name="code" value="{{ old('code', $code) }}" required>
            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Join room</button>
                <a class="button secondary" href="{{ route('dashboard') }}">Back to dashboard</a>
            </div>
        </form>

        <p class="muted">If the code is wrong the room is not found; if the host's subscription lapsed, the room is not active.</p>
    </div>
@endsection
