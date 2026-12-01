@extends('layouts.app')

@section('title', 'Log a hangover')

@section('content')
    <div class="card">
        <h2>Log a hangover</h2>
        <p class="muted">Be blunt. Every field is validated and saved, and the cost is calculated from the rules in the database.</p>

        <form method="POST" action="{{ route('logs.store') }}">
            @csrf

            <label for="loss_amount">Loss amount ($)</label>
            <input type="number" id="loss_amount" name="loss_amount" min="0.01" step="0.01" value="{{ old('loss_amount') }}" required>

            <label for="platform">Platform</label>
            <select id="platform" name="platform" required>
                @foreach ($platforms as $platform)
                    <option value="{{ $platform->platform }}" {{ old('platform') == $platform->platform ? 'selected' : '' }}>{{ ucfirst($platform->platform) }} (${{ number_format($platform->fee, 2) }} fee)</option>
                @endforeach
            </select>

            <label for="loss_time">When did it happen?</label>
            <input type="datetime-local" id="loss_time" name="loss_time" value="{{ old('loss_time', now()->format('Y-m-d\TH:i')) }}" required>

            <label for="hours_spent">Hours spent</label>
            <input type="number" id="hours_spent" name="hours_spent" min="0" max="24" step="0.5" value="{{ old('hours_spent') }}" required>

            <label for="hourly_value">Your hourly value ($, blank = your saved value or the $25 fallback)</label>
            <input type="number" id="hourly_value" name="hourly_value" min="0" max="1000" step="1" value="{{ old('hourly_value') }}">

            <label for="missed_opportunity">Missed opportunity estimate ($0-$100)</label>
            <input type="number" id="missed_opportunity" name="missed_opportunity" min="0" max="100" step="1" value="{{ old('missed_opportunity', 0) }}">

            <label for="emotion">Emotional trigger</label>
            <select id="emotion" name="emotion" required>
                <option value="anger" {{ old('emotion') == 'anger' ? 'selected' : '' }}>Anger</option>
                <option value="regret" {{ old('emotion') == 'regret' ? 'selected' : '' }}>Regret</option>
                <option value="fomo" {{ old('emotion') == 'fomo' ? 'selected' : '' }}>FOMO</option>
                <option value="revenge_trade" {{ old('emotion') == 'revenge_trade' ? 'selected' : '' }}>Revenge trade</option>
            </select>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Save the log</button>
                <a class="button secondary" href="{{ route('dashboard') }}">Back</a>
            </div>
        </form>
    </div>
@endsection
