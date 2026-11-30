@extends('layouts.app')

@section('title', 'Room settings')

@section('content')
    <div class="card">
        <h2>{{ $room->title }} — settings</h2>
        <p class="muted">Host only. Everything here is stored in the shared database.</p>

        <form method="POST" action="{{ route('rooms.settings.update', $room) }}">
            @csrf
            @method('PUT')

            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="{{ old('title', $room->title) }}" required>

            <label for="description">Description</label>
            <input type="text" id="description" name="description" value="{{ old('description', $room->description) }}">

            <label for="invite_code">Invite code</label>
            <input type="text" id="invite_code" name="invite_code" value="{{ old('invite_code', $room->invite_code) }}" required>

            <label for="max_members">Max members</label>
            <input type="number" id="max_members" name="max_members" value="{{ old('max_members', $room->rule('max_members', '50')) }}" min="1" required>

            <label for="allow_deals">Allow deals</label>
            <input type="checkbox" id="allow_deals" name="allow_deals" value="1" @if ($room->ruleIsTruthy('allow_deals')) checked @endif>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Save</button>
            </div>
        </form>

        <p class="muted">
            Current invite: <span class="code">{{ $invite ? $invite->code : $room->invite_code }}</span>
            · status <span class="badge {{ $room->status }}">{{ $room->status }}</span>
            · {{ $room->memberCount() }} member(s)
        </p>
    </div>

    <div class="card">
        <h2>Delete room</h2>
        <p class="muted">Deleting soft-deletes the room and disables its invite codes. The posts stay in the database.</p>
        <form method="POST" action="{{ route('rooms.delete', $room) }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="button danger">Delete room</button>
        </form>
    </div>
@endsection
