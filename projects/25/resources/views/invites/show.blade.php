@extends('layouts.app')

@section('title', 'Client invite')

@section('content')
    @if (! $invite)
        <div class="card">
            <h1>Invite link not found</h1>
            <p class="muted">That link does not match an invite. Ask your caseworker to send it again.</p>
            <div class="row" style="margin-top: 12px;">
                <a class="button" href="{{ route('login') }}">Sign in</a>
            </div>
        </div>
    @elseif (! $invite->isValid())
        <div class="card">
            <h1>This invite link expired</h1>
            <p>
                Invite links last 7 days. This one expired on
                {{ $invite->expires_at->format('M j, Y') }} (status: {{ $invite->status }}).
            </p>
            <p class="muted">Repair: ask your caseworker to send a new invite from the client list.</p>
            <div class="row" style="margin-top: 12px;">
                <a class="button" href="{{ route('login') }}">Sign in anyway</a>
            </div>
        </div>
    @else
        <div class="card">
            <h1>{{ $client?->display_name ?? 'Your' }} home base is ready</h1>
            <p>
                {{ $invite->org?->name ?? 'The organization' }} invited you to Hearthline. Sign in with
                Albert Pass to open your home page, set an anchor, and get one next action.
            </p>
            <p class="muted">This link expires on {{ $invite->expires_at->format('M j, Y') }}.</p>
            <div class="row" style="margin-top: 12px;">
                <a class="button" href="{{ route('auth.start') }}">Sign in with Albert Pass</a>
            </div>
        </div>
    @endif
@endsection
