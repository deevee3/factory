@extends('layouts.app')

@section('title', 'Daily check-in')

@section('content')
    <div class="card">
        <h2>Daily check-in for {{ $couple->partner_a_name }} and {{ $couple->partner_b_name }}</h2>
        <p class="muted">Two minutes each. Mood and stress are 1 (bad) to 5 (good for mood, 5 for high stress).</p>

        <form method="POST" action="{{ route('check-in.store') }}">
            @csrf

            <label for="partner">Partner</label>
            <select id="partner" name="partner" required>
                <option value="A" {{ old('partner') === 'A' ? 'selected' : '' }}>{{ $couple->partner_a_name }} (A)</option>
                <option value="B" {{ old('partner') === 'B' ? 'selected' : '' }}>{{ $couple->partner_b_name }} (B)</option>
            </select>

            <label for="day">Day</label>
            <input type="date" id="day" name="day" value="{{ old('day', $today) }}">

            <label for="mood">Mood (1-5)</label>
            <select id="mood" name="mood" required>
                @for ($i = 1; $i <= 5; $i++)
                    <option value="{{ $i }}" {{ (int) old('mood', 3) === $i ? 'selected' : '' }}>{{ $i }}</option>
                @endfor
            </select>

            <label for="stress">Stress (1-5)</label>
            <select id="stress" name="stress" required>
                @for ($i = 1; $i <= 5; $i++)
                    <option value="{{ $i }}" {{ (int) old('stress', 3) === $i ? 'selected' : '' }}>{{ $i }}</option>
                @endfor
            </select>

            <label for="concern">Concern</label>
            <input type="text" id="concern" name="concern" value="{{ old('concern') }}" placeholder="work, money, bedtime...">

            <label for="need">Need</label>
            <input type="text" id="need" name="need" value="{{ old('need') }}" placeholder="help with bedtime, more time together...">

            <label for="conflict_text">Conflict text (optional)</label>
            <textarea id="conflict_text" name="conflict_text" placeholder="What is actually bothering you?">{{ old('conflict_text') }}</textarea>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Submit</button>
                <a class="button secondary" href="{{ route('dashboard') }}">Back</a>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Last 7 days</h2>
        @if ($checkIns->isEmpty())
            <p class="muted">No check-ins logged yet.</p>
        @else
            <table>
                <tr><th>Day</th><th>Partner</th><th>Mood</th><th>Stress</th><th>Concern</th><th>Need</th></tr>
                @foreach ($checkIns as $checkIn)
                    <tr>
                        <td>{{ $checkIn->day->toDateString() }}</td>
                        <td>{{ $checkIn->partner }}</td>
                        <td>{{ $checkIn->mood }}</td>
                        <td>{{ $checkIn->stress }}</td>
                        <td>{{ $checkIn->concern }}</td>
                        <td>{{ $checkIn->need }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>
@endsection
