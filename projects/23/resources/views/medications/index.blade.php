@extends('layouts.app')

@section('title', 'Medications')

@section('content')
    <div class="card">
        <h2>Add a medication</h2>
        <form method="POST" action="{{ route('medications.store') }}">
            @csrf

            <label for="medication_name">Medication</label>
            <input type="text" id="medication_name" name="medication_name" value="{{ old('medication_name') }}" required>

            <label for="dose">Dose</label>
            <input type="text" id="dose" name="dose" value="{{ old('dose') }}">

            <label for="frequency">Frequency</label>
            <input type="text" id="frequency" name="frequency" value="{{ old('frequency') }}">

            <label for="refill_due_date">Refill due date</label>
            <input type="date" id="refill_due_date" name="refill_due_date" value="{{ old('refill_due_date') }}">

            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="3">{{ old('notes') }}</textarea>

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save medication</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Medication schedule</h2>
        @if ($medications->isEmpty())
            <p class="muted">No medications tracked yet.</p>
        @else
            <ul class="care-list">
                @foreach ($medications as $medication)
                    <li>
                        <span class="status {{ str_replace(' ', '-', strtolower($medication->dueStatus())) }}">{{ $medication->dueStatus() }}</span>
                        <strong>{{ $medication->medication_name }}</strong>
                        <span class="muted">
                            — {{ $medication->dose ?? 'no dose' }}, {{ $medication->frequency ?? 'as needed' }}
                            · refill {{ $medication->refill_due_date ? $medication->refill_due_date->toDateString() : 'no date' }}
                        </span>
                        <div class="row" style="margin-top: 6px;">
                            @if ($medication->status !== 'done')
                                <form class="inline" method="POST" action="{{ route('medications.done', $medication) }}">
                                    @csrf
                                    <button type="submit" class="button secondary">Mark refill done</button>
                                </form>
                            @endif
                            <form class="inline" method="POST" action="{{ route('medications.destroy', $medication) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="button danger">Remove</button>
                            </form>
                        </div>
                        @if ($medication->notes)
                            <p class="muted">{{ $medication->notes }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
