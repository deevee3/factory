@extends('layouts.app')

@section('title', 'Focus session')

@section('content')
    <div class="card">
        <h2>{{ $session->contentTypeName() }}
            @if ($session->pack_item_id)
                <span class="badge">pack session</span>
            @endif
        </h2>
        <p class="muted">Target: {{ $session->durationMinutes() }} minutes · started {{ $session->started_at->format('H:i') }} UTC</p>

        @if ($session->isOpen())
            <div class="timer" id="timer">{{ $session->elapsedSeconds() }} s / {{ $session->duration_seconds }} s</div>
            <div class="progress"><div class="progress-fill" id="progress-fill" style="width: {{ $session->progressPercent() }}%;"></div></div>
            <p class="muted">{{ $session->progressPercent() }}% of the target elapsed. The timer is only the display; the session is stored server-side.</p>
        @else
            <div class="timer">Finished — {{ $session->elapsedSeconds() }} s of {{ $session->duration_seconds }} s</div>
            <div class="progress"><div class="progress-fill" style="width: {{ $session->progressPercent() }}%;"></div></div>
        @endif
    </div>

    <div class="card">
        <h2>Log a distraction</h2>
        <p class="muted">Each tap adds 1 to the distraction count. {{ $session->distraction_count }} logged so far.</p>
        <div class="row" style="margin-top: 10px;">
            <form class="inline" method="POST" action="{{ route('sessions.distraction', $session) }}">
                @csrf
                <button type="submit" class="button ember" @if(!$session->isOpen()) disabled @endif>{{ $preferences->labelOne() }}</button>
            </form>
            <form class="inline" method="POST" action="{{ route('sessions.distraction', $session) }}">
                @csrf
                <button type="submit" class="button ember" @if(!$session->isOpen()) disabled @endif>{{ $preferences->labelTwo() }}</button>
            </form>
            <a class="button secondary" href="{{ route('settings') }}">Change the button labels</a>
        </div>
    </div>

    <div class="card">
        <h2>End screen</h2>
        @if ($session->isOpen())
            <p class="muted">Ending saves the elapsed time, the distraction count and the reflection from the rule table.</p>
            <form method="POST" action="{{ route('sessions.end', $session) }}">
                @csrf
                <div class="row">
                    <button type="submit" class="button moss">End session</button>
                    <a class="button secondary" href="{{ route('dashboard') }}">Back to dashboard</a>
                </div>
            </form>
        @else
            <p><strong>{{ $session->reflection }}</strong></p>
            <p class="muted">
                Ended {{ $session->ended_at?->format('H:i') }} UTC ·
                {{ $session->elapsedSeconds() }} s elapsed ·
                {{ $session->distraction_count }} distraction(s) ·
                sessions completed: {{ $sessionsCompleted }}
            </p>
            <div class="row" style="margin-top: 12px;">
                <a class="button" href="{{ route('history') }}">Session history</a>
                <a class="button secondary" href="{{ route('dashboard') }}">Start another session</a>
            </div>
        @endif
    </div>

    @if ($session->isOpen())
        <script>
            (function () {
                const start = {{ $session->started_at->getTimestamp() }};
                const total = {{ $session->duration_seconds }};
                const timer = document.getElementById('timer');
                const fill = document.getElementById('progress-fill');

                function fmt(seconds) {
                    const m = Math.floor(seconds / 60);
                    const s = seconds % 60;
                    return m + ':' + String(s).padStart(2, '0');
                }

                function tick() {
                    const elapsed = Math.max(0, Math.min(total, Math.floor(Date.now() / 1000) - start));
                    timer.textContent = fmt(elapsed) + ' / ' + fmt(total);
                    fill.style.width = (total ? Math.round((elapsed / total) * 100) : 0) + '%';
                }

                tick();
                setInterval(tick, 1000);
            })();
        </script>
    @endif
@endsection
