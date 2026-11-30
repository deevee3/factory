@extends('layouts.app')

@section('title', $room->title)

@section('content')
    <div class="card">
        <h2>{{ $room->title }} <span class="badge {{ $room->status }}">{{ $room->status }}</span></h2>
        <p>{{ $room->description }}</p>
        <p class="muted">
            {{ $room->memberCount() }} member(s) ·
            invite code <span class="code">{{ $room->invite_code }}</span> ·
            max {{ $room->rule('max_members', '50') }} members ·
            deals {{ $room->ruleIsTruthy('allow_deals') ? 'allowed' : 'not allowed' }}
        </p>

        <div class="row" style="margin-top: 12px;">
            <button type="button" class="button secondary" id="copy-invite" data-code="{{ $invite ? $invite->code : $room->invite_code }}">
                Copy invite code
            </button>
            @if ($room->isHost($user ?? null))
                <a class="button secondary" href="{{ route('rooms.settings', $room) }}">Room settings</a>
            @endif
            <form class="inline" method="POST" action="{{ route('rooms.leave', $room) }}">
                @csrf
                <button type="submit" class="button secondary">Leave room</button>
            </form>
        </div>
    </div>

    @if ($room->canWrite())
        <div class="card">
            <h2>Post something</h2>
            <form method="POST" action="{{ route('rooms.posts.store', $room) }}">
                @csrf
                <label for="title">Title</label>
                <input type="text" id="title" name="title" value="{{ old('title') }}" required>

                <label for="body">Body</label>
                <textarea id="body" name="body" required></textarea>

                <label for="deal_price">Deal price (optional)</label>
                <input type="text" id="deal_price" name="deal_price" value="{{ old('deal_price') }}">

                <label for="deal_link">Deal link (optional)</label>
                <input type="url" id="deal_link" name="deal_link" value="{{ old('deal_link') }}">

                <div class="row" style="margin-top: 14px;">
                    <button type="submit" class="button">Post</button>
                </div>
            </form>
        </div>
    @else
        <div class="card">
            <p class="muted">This room is read-only: its subscription is {{ $room->status }}. You can read the posts, but posting and replying are closed.</p>
        </div>
    @endif

    <div class="card">
        <h2>Room feed</h2>
        @if ($posts->isEmpty())
            <p class="muted">No posts yet. This room is quiet — add the first one.</p>
        @else
            @foreach ($posts as $post)
                <div class="post">
                    <h3>{{ $post->title }}</h3>
                    <p>{{ $post->body }}</p>
                    @if ($post->deal_price || $post->deal_link)
                        <p class="deal">
                            @if ($post->deal_price) Deal price: {{ $post->deal_price }} @endif
                            @if ($post->deal_link) · <a href="{{ $post->deal_link }}">{{ $post->deal_link }}</a> @endif
                        </p>
                    @endif
                    <p class="muted">
                        by {{ $post->author?->name ?? 'a member' }} ·
                        {{ $post->created_at?->toDateString() }}
                    </p>

                    @foreach ($post->replies as $reply)
                        <div class="reply">
                            <strong>{{ $reply->author?->name ?? 'a member' }}</strong>
                            <p>{{ $reply->body }}</p>
                        </div>
                    @endforeach

                    @if ($room->canWrite() && $room->ruleIsTruthy('reply_enabled'))
                        <form method="POST" action="{{ route('posts.replies.store', $post) }}">
                            @csrf
                            <label for="reply-{{ $post->id }}">Reply</label>
                            <textarea id="reply-{{ $post->id }}" name="body" required></textarea>
                            <div class="row" style="margin-top: 8px;">
                                <button type="submit" class="button secondary">Reply</button>
                            </div>
                        </form>
                    @endif
                </div>
            @endforeach
        @endif
    </div>

    <script>
        document.getElementById('copy-invite').addEventListener('click', function () {
            const code = this.dataset.code;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(code);
                this.textContent = 'Invite code copied';
            } else {
                this.textContent = 'Invite code: ' + code;
            }
        });
    </script>
@endsection
