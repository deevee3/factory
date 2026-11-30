@extends('layouts.app')

@section('title', 'Deliverable intake')

@section('content')
    <div class="card">
        <h1>Submit a deliverable for review</h1>
        <p class="muted">The rule tables classify the deliverable type from your task and draft text. Paying for a review puts a named human on it.</p>

        <form method="POST" action="{{ route('deliverables.store') }}">
            @csrf

            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="{{ old('title') }}" required>

            <label for="task_text">Task text</label>
            <textarea id="task_text" name="task_text" required>{{ old('task_text') }}</textarea>

            <label for="draft_text">Draft text</label>
            <textarea id="draft_text" name="draft_text">{{ old('draft_text') }}</textarea>

            <label for="deadline">Deadline</label>
            <input type="date" id="deadline" name="deadline" value="{{ old('deadline') }}">

            <label for="risk_level">Risk level</label>
            <select id="risk_level" name="risk_level" required>
                @foreach ($riskLevels as $level)
                    <option value="{{ $level }}" {{ old('risk_level', 'AI draft only') === $level ? 'selected' : '' }}>{{ $level }}</option>
                @endforeach
            </select>

            <label for="contact_email">Contact email</label>
            <input type="email" id="contact_email" name="contact_email" value="{{ old('contact_email', auth()->user()->email) }}">

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Submit deliverable</button>
                <a class="button secondary" href="{{ route('rules') }}">See the rules used</a>
            </div>
        </form>
    </div>
@endsection
