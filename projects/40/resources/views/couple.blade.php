@extends('layouts.app')

@section('title', 'Couple profile')

@section('content')
    <div class="card">
        <h2>Couple profile</h2>
        <p class="muted">Saved to the couple record, one profile per account.</p>

        <form method="POST" action="{{ route('couple.update') }}">
            @csrf

            <label for="partner_a_name">Partner A name</label>
            <input type="text" id="partner_a_name" name="partner_a_name"
                   value="{{ old('partner_a_name', $couple ? $couple->partner_a_name : '') }}" required>

            <label for="partner_b_name">Partner B name</label>
            <input type="text" id="partner_b_name" name="partner_b_name"
                   value="{{ old('partner_b_name', $couple ? $couple->partner_b_name : '') }}" required>

            <label for="timezone">Timezone</label>
            <input type="text" id="timezone" name="timezone"
                   value="{{ old('timezone', $couple ? $couple->timezone : 'UTC') }}" required>

            <label for="reminder_time">Weekly check-in reminder time</label>
            <input type="time" id="reminder_time" name="reminder_time"
                   value="{{ old('reminder_time', $couple ? $couple->reminder_time : '20:00') }}" required>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Save</button>
                <a class="button secondary" href="{{ route('dashboard') }}">Back to dashboard</a>
            </div>
        </form>
    </div>
@endsection
