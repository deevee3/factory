@extends('layouts.app')

@section('title', 'Artifacts')

@section('content')
    <div class="card">
        <h1>Artifacts</h1>
        <p class="muted">The real thing you built instead of the theater: a report, a tool, a repo, a client project.</p>
        <p>
            Review access:
            <span class="badge {{ $reviewPaid ? 'paid' : 'draft' }}">{{ $reviewPaid ? 'review paid' : 'review not paid' }}</span>
        </p>

        <form method="POST" action="{{ route('artifacts.store') }}">
            @csrf
            <label for="title">Artifact title</label>
            <input type="text" id="title" name="title" placeholder="Weekly metrics report I actually shipped" required>

            <label for="type">Type</label>
            <input type="text" id="type" name="type" placeholder="report, tool, repo, client project">

            <label for="description">What it does</label>
            <textarea id="description" name="description" placeholder="What problem it solves and who uses it."></textarea>

            <label for="url">Link</label>
            <input type="url" id="url" name="url" placeholder="https://github.com/you/project">

            @if ($latestPlan)
                <input type="hidden" name="exit_plan_id" value="{{ $latestPlan->id }}">
            @endif

            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Save artifact</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Your artifacts</h2>
        <table>
            <thead>
                <tr><th>Title</th><th>Type</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($artifacts as $artifact)
                    <tr>
                        <td><a href="{{ route('artifacts.show', $artifact) }}">{{ $artifact->title }}</a></td>
                        <td>{{ $artifact->type ?? '—' }}</td>
                        <td><span class="badge {{ $artifact->status }}">{{ $artifact->status }}</span></td>
                        <td><a href="{{ route('artifacts.show', $artifact) }}">Open</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="muted">Nothing saved yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
