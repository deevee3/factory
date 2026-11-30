@extends('layouts.app')

@section('title', 'Private rooms for trusted people')

@section('content')
    <div class="card">
        <h1>A quiet room, not a public feed</h1>
        <p>{{ config('theme.tagline') }}</p>
        <p>
            The public internet reads like an ad with a bot farm behind it. The good
            conversations — the questions, the recommendations, the local deals — happen
            in small groups of people you actually trust. Quiet Den is one closed door
            per group: you invite people in, they post and reply, and nothing is
            broadcast to anyone outside the room.
        </p>
        <div class="row" style="margin-top: 14px;">
            <a class="button" href="{{ route('login') }}">Sign in</a>
            <a class="button secondary" href="{{ route('join', ['code' => 'DEN-DEALS-2026']) }}">Join demo room</a>
            <a class="button secondary" href="{{ route('billing') }}">Create a room</a>
        </div>
        <p class="muted">
            Rooms are invite-only: sign in first, then join with an invite code.
            A room can be created by a host with an active subscription.
        </p>
    </div>

    <div class="card">
        <h2>How a room works</h2>
        <ol>
            <li>The host opens a room and sets an invite code, a member limit, and whether deals are allowed.</li>
            <li>People join with that code. No code, no entry — there is no search, no public feed, no discovery.</li>
            <li>Members post questions, recommendations, or local deals. Deal price and link are just text.</li>
            <li>Members reply. Posts are not live chat; they are a slow, readable room feed.</li>
            <li>If the subscription lapses, the room goes read-only and the invite codes stop working.</li>
        </ol>
    </div>

    <div class="card">
        <h2>Demo room</h2>
        @if ($demoRoom)
            <p><strong>{{ $demoRoom->title }}</strong> <span class="badge active">{{ $demoRoom->status }}</span></p>
            <p>{{ $demoRoom->description }}</p>
            <p>Invite code: <span class="code">{{ $demoRoom->invite_code }}</span></p>
            <div class="row" style="margin-top: 12px;">
                <a class="button" href="{{ route('join', ['code' => $demoRoom->invite_code]) }}">Join demo room</a>
            </div>

            @if ($rules->isNotEmpty())
                <table>
                    <thead>
                        <tr><th>Room rule</th><th>Value</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($rules as $rule)
                            <tr>
                                <td>{{ $rule->rule_key }}</td>
                                <td>{{ $rule->rule_value }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        @else
            <p class="muted">The shared database is not reachable right now, so the demo room cannot be read. Quiet Den is still running — fix the DB_* settings in .env and the room comes back.</p>
        @endif
    </div>

    @if ($demoRoom)
        <div class="card">
            <h2>What the demo room looks like</h2>
            <p class="muted">Five seed posts from the day-one room, straight from the shared database.</p>
            @foreach ($demoPosts as $post)
                <div class="post">
                    <h3>{{ $post->title }}</h3>
                    <p>{{ $post->body }}</p>
                    @if ($post->deal_price || $post->deal_link)
                        <p class="deal">
                            @if ($post->deal_price) Deal price: {{ $post->deal_price }} @endif
                            @if ($post->deal_link) · <a href="{{ $post->deal_link }}">{{ $post->deal_link }}</a> @endif
                        </p>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <h2>Plans</h2>
        <table>
            <thead>
                <tr><th>Plan</th><th>Price</th><th>What you get</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>Free member</td>
                    <td>$0</td>
                    <td>Join an active room with an invite code, read it, post, and reply.</td>
                </tr>
                <tr>
                    <td>Host room</td>
                    <td>$9/mo</td>
                    <td>Your own room, your invite code, room rules, and member management.</td>
                </tr>
            </tbody>
        </table>
    </div>
@endsection
