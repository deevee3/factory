@extends('layouts.app')

@section('title', 'Care summary')

@section('content')
    <div class="card">
        <h2>Care summary for {{ $workspace->parent_name }}</h2>
        <p class="muted">
            {{ $isPaid ? 'Full export: tasks, medications, appointments, and notes.' : 'Free plan: the short summary. Upgrade for the full export.' }}
        </p>

        <textarea id="summary-text" rows="8" style="max-width: 640px;">{{ $summary }}</textarea>

        <div class="row" style="margin-top: 12px;">
            <button type="button" class="button accent" id="copy-summary">Copy summary</button>
            <a class="button secondary" href="{{ route('dashboard') }}">Back to dashboard</a>
        </div>
    </div>

    <script>
        document.getElementById('copy-summary').addEventListener('click', function () {
            const text = document.getElementById('summary-text').value;

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    document.getElementById('copy-summary').textContent = 'Copied';
                });
            } else {
                const area = document.getElementById('summary-text');
                area.select();
                document.execCommand('copy');
                document.getElementById('copy-summary').textContent = 'Copied';
            }
        });
    </script>
@endsection
