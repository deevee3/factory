@extends('layouts.app')

@section('title', 'Appointments')

@section('content')
    <div class="card">
        <h2>Add an appointment</h2>
        <form method="POST" action="{{ route('appointments.store') }}">
            @csrf

            <label for="provider">Provider</label>
            <input type="text" id="provider" name="provider" value="{{ old('provider') }}" required>

            <label for="date">Date</label>
            <input type="date" id="date" name="date" value="{{ old('date') }}" required>

            <label for="time">Time</label>
            <input type="text" id="time" name="time" value="{{ old('time') }}" placeholder="14:00">

            <label for="location">Location</label>
            <input type="text" id="location" name="location" value="{{ old('location') }}">

            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="3">{{ old('notes') }}</textarea>

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save appointment</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Appointment log</h2>
        @if ($appointments->isEmpty())
            <p class="muted">No appointments logged yet.</p>
        @else
            <ul class="care-list">
                @foreach ($appointments as $appointment)
                    <li>
                        <span class="status {{ str_replace(' ', '-', strtolower($appointment->dueStatus())) }}">{{ $appointment->dueStatus() }}</span>
                        <strong>{{ $appointment->provider }}</strong>
                        <span class="muted">
                            — {{ $appointment->date->toDateString() }}{{ $appointment->time ? ' at ' . $appointment->time : '' }}
                            {{ $appointment->location ? ' · ' . $appointment->location : '' }}
                        </span>
                        <div class="row" style="margin-top: 6px;">
                            @if ($appointment->status !== 'done')
                                <form class="inline" method="POST" action="{{ route('appointments.done', $appointment) }}">
                                    @csrf
                                    <button type="submit" class="button secondary">Mark done</button>
                                </form>
                            @endif
                            <form class="inline" method="POST" action="{{ route('appointments.destroy', $appointment) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="button danger">Remove</button>
                            </form>
                        </div>
                        @if ($appointment->notes)
                            <p class="muted">{{ $appointment->notes }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
