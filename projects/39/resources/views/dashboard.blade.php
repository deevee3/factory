@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h2>{{ $user->name }}</h2>
        <p class="muted">{{ $user->email }} · sessions completed: <strong>{{ $sessionsCompleted }}</strong></p>
        <p class="muted">
            Pack:
            @if ($user->hasPack())
                <span class="badge">unlocked</span>
            @else
                <span class="badge plain">not bought</span>
                <a href="{{ route('billing') }}">Buy the Finish-a-book pack, $19</a>
            @endif
        </p>
    </div>

    <div class="card">
        <h2>Current focus target</h2>
        @if ($openSession)
            <p>
                <strong>{{ $openSession->contentTypeName() }}</strong> ·
                {{ $openSession->durationMinutes() }} min target ·
                {{ $openSession->progressPercent() }}% elapsed ·
                {{ $openSession->distraction_count }} distraction(s) logged
            </p>
            <div class="progress"><div class="progress-fill" style="width: {{ $openSession->progressPercent() }}%;"></div></div>
            <div class="row" style="margin-top: 12px;">
                <a class="button moss" href="{{ route('sessions.show', $openSession) }}">Continue this session</a>
            </div>
        @else
            <p class="muted">
                Nothing open right now. Your default is
                <strong>{{ $preferences->defaultContentType()?->name ?? 'a content type you pick below' }}</strong>
                @if ($preferences->default_duration_minutes)
                    for {{ $preferences->default_duration_minutes }} minutes
                @endif
                — set it in Settings.
            </p>
        @endif
    </div>

    <div class="card">
        <h2>Start a session</h2>
        <form method="POST" action="{{ route('sessions.store') }}">
            @csrf
            <label for="content_type_id">Content type</label>
            <select id="content_type_id" name="content_type_id">
                @foreach ($contentTypes as $type)
                    <option value="{{ $type->id }}" @if($preferences->defaultContentType()?->id === $type->id) selected @endif>
                        {{ $type->name }} ({{ $type->default_duration_minutes }} min)
                    </option>
                @endforeach
            </select>

            <label for="duration_minutes">Length in minutes (blank uses the default for that type)</label>
            <input type="number" id="duration_minutes" name="duration_minutes" min="1" max="240"
                   value="{{ old('duration_minutes', $preferences->default_duration_minutes) }}">

            <label for="new_content_type">Or name a new content type (optional)</label>
            <input type="text" id="new_content_type" name="new_content_type" maxlength="60" value="{{ old('new_content_type') }}">

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Start session</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Recent sessions</h2>
        @if ($recentSessions->count())
            <table>
                <thead>
                    <tr>
                        <th>Content</th>
                        <th>Target</th>
                        <th>Elapsed</th>
                        <th>Distractions</th>
                        <th>Reflection</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentSessions as $session)
                        <tr>
                            <td><a href="{{ route('sessions.show', $session) }}">{{ $session->contentTypeName() }}</a></td>
                            <td>{{ $session->durationMinutes() }} min</td>
                            <td>{{ $session->elapsedSeconds() }} s</td>
                            <td>{{ $session->distraction_count }}</td>
                            <td>{{ $session->reflection }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="muted"><a href="{{ route('history') }}">All sessions</a></p>
        @else
            <p class="muted">No completed sessions yet. Start one above — it is saved in the shared database and shows up here after reload.</p>
        @endif
    </div>
@endsection
