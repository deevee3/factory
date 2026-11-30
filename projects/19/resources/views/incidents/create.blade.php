@extends('layouts.app')

@section('title', 'Incident report')

@section('content')
    <div class="card">
        <h1>Report an incident on “{{ $deliverable->title }}”</h1>
        <p class="muted">{{ $incidentBehavior }}</p>

        <form method="POST" action="{{ route('incidents.store', $deliverable) }}">
            @csrf

            <label for="description">What went wrong</label>
            <textarea id="description" name="description" required>{{ old('description') }}</textarea>

            <label for="severity">Severity</label>
            <select id="severity" name="severity" required>
                @foreach (['low', 'medium', 'high'] as $severity)
                    <option value="{{ $severity }}" {{ old('severity', 'medium') === $severity ? 'selected' : '' }}>{{ $severity }}</option>
                @endforeach
            </select>

            <label for="requested_fix">Requested fix</label>
            <textarea id="requested_fix" name="requested_fix">{{ old('requested_fix') }}</textarea>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Submit incident</button>
                <a class="button secondary" href="{{ route('deliverables.show', $deliverable) }}">Back to deliverable</a>
            </div>
        </form>
    </div>
@endsection
