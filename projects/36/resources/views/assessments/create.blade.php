@extends('layouts.app')

@section('title', 'Assessment')

@section('content')
    <div class="card">
        <h1>The 10-question assessment</h1>
        <p class="muted">Answers are saved to the shared iMac database and run through the
            stored rule engine. No investment, legal, or medical advice — income figures are estimates.</p>

        <form method="POST" action="{{ route('assessments.store') }}">
            @csrf

            <label for="label">Who is this for? (optional)</label>
            <input type="text" id="label" name="label" value="{{ old('label') }}" maxlength="100">

            <label for="age">Age (45-70)</label>
            <input type="number" id="age" name="age" value="{{ old('age') }}" min="45" max="70" required>

            <label for="savings_band">Savings band</label>
            <select id="savings_band" name="savings_band" required>
                @foreach ($savingsBands as $band)
                    <option value="{{ $band }}" {{ old('savings_band') === $band ? 'selected' : '' }}>
                        {{ ['under_10k' => 'Under $10k', '10k_to_50k' => '$10k-$50k', 'over_50k' => 'Over $50k'][$band] }}
                    </option>
                @endforeach
            </select>

            <label for="health_band">Health, 1-10 (1 = struggling, 10 = strong)</label>
            <input type="number" id="health_band" name="health_band" value="{{ old('health_band') }}" min="1" max="10" required>

            <label for="skill_keyword">Strongest skill</label>
            <select id="skill_keyword" name="skill_keyword" required>
                @foreach ($keywords as $keyword)
                    <option value="{{ $keyword }}" {{ old('skill_keyword') === $keyword ? 'selected' : '' }}>{{ $keyword }}</option>
                @endforeach
            </select>

            <label for="desired_work_keyword">Work you want to do</label>
            <select id="desired_work_keyword" name="desired_work_keyword" required>
                @foreach ($keywords as $keyword)
                    <option value="{{ $keyword }}" {{ old('desired_work_keyword') === $keyword ? 'selected' : '' }}>{{ $keyword }}</option>
                @endforeach
            </select>

            <label for="retirement_age">Age you plan to stop working</label>
            <input type="number" id="retirement_age" name="retirement_age" value="{{ old('retirement_age') }}" min="45" max="120" required>

            <label for="available_hours">Hours you can put in each week (0-21+)</label>
            <input type="number" id="available_hours" name="available_hours" value="{{ old('available_hours') }}" min="0" max="80" required>

            <label for="income_need">Income you need each month ($)</label>
            <input type="number" id="income_need" name="income_need" value="{{ old('income_need') }}" min="0" max="100000" required>

            <label for="social_connection_need">How much do you need human connection from this work?</label>
            <select id="social_connection_need" name="social_connection_need" required>
                @foreach ($needs as $need)
                    <option value="{{ $need }}" {{ old('social_connection_need') === $need ? 'selected' : '' }}>{{ ucfirst($need) }}</option>
                @endforeach
            </select>

            <label for="risk_tolerance">Risk tolerance</label>
            <select id="risk_tolerance" name="risk_tolerance" required>
                @foreach ($needs as $need)
                    <option value="{{ $need }}" {{ old('risk_tolerance') === $need ? 'selected' : '' }}>{{ ucfirst($need) }}</option>
                @endforeach
            </select>

            <div class="row" style="margin-top: 18px;">
                <button type="submit" class="button">Save assessment &amp; generate plan</button>
                <a class="button secondary" href="{{ route('dashboard') }}">Cancel</a>
            </div>
        </form>
    </div>
@endsection
