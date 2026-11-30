@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h2>{{ $user->name }}</h2>
        <p class="muted">{{ $user->email }} · rooms you can read: {{ $rooms->count() }}</p>
        <div class="row" style="margin-top: 12px;">
            @if ($canCreateRoom)
                <form method="POST" action="{{ route('rooms.create') }}" class="row">
                    @csrf
                    <input type="text" name="title" placeholder="New room title" value="My quiet room">
                    <button type="submit" class="button">Create room</button>
                </form>
            @else
                <a class="button secondary" href="{{ route('billing') }}">Create a room — needs a Host room subscription</a>
            @endif
            <a class="button secondary" href="{{ route('billing') }}">Billing</a>
            <a class="button secondary" href="{{ route('settings') }}">Account settings</a>
        </div>
    </div>

    <div class="card">
        <h2>Join a room</h2>
        <form method="POST" action="{{ route('join.submit') }}" class="row">
            @csrf
            <input type="text" name="code" placeholder="Invite code, e.g. DEN-DEALS-2026" value="{{ old('code', '') }}">
            <button type="submit" class="button">Join room</button>
        </form>
        <p class="muted">A code only opens a room that is active. Non-members cannot read a room.</p>
    </div>

    <div class="card">
        <h2>Your rooms</h2>
        @if ($rooms->isEmpty())
            <p class="muted">No rooms yet. Join one with an invite code, or subscribe to host your own.</p>
        @else
            <table>
                <thead>
                    <tr><th>Room</th><th>Status</th><th>Members</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($rooms as $room)
                        <tr>
                            <td><a href="{{ route('rooms.feed', $room) }}">{{ $room->title }}</a></td>
                            <td><span class="badge {{ $room->status }}">{{ $room->status }}</span></td>
                            <td>{{ $room->memberCount() }}</td>
                            <td>
                                <a href="{{ route('rooms.feed', $room) }}">Feed</a>
                                @if ($room->isHost($user))
                                    · <a href="{{ route('rooms.settings', $room) }}">Settings</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Recent posts</h2>
        @if ($recentPosts->isEmpty())
            <p class="muted">Nothing posted in your rooms yet.</p>
        @else
            <table>
                <thead>
                    <tr><th>Post</th><th>Room</th><th>When</th></tr>
                </thead>
                <tbody>
                    @foreach ($recentPosts as $post)
                        <tr>
                            <td><a href="{{ route('rooms.feed', $post->room_id) }}">{{ $post->title }}</a></td>
                            <td>{{ $post->room?->title }}</td>
                            <td>{{ $post->created_at?->toDateString() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Subscription</h2>
        @if ($subscription)
            <p>Stripe status: <strong>{{ $subscription->stripe_status }}</strong></p>
        @else
            <p class="muted">No Stripe subscription yet. Free members can join a room they were invited to.</p>
        @endif
        <p><a href="{{ route('billing') }}">Billing</a></p>
    </div>
@endsection
