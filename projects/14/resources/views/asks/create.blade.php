@extends('layouts.app')

@section('title', 'Ask for a pick')

@section('content')
    <div class="card">
        <h2>Ask for one confident pick</h2>
        <p class="muted">City, occasion, budget band, vibe, dietary need, and how much time you have. D'Vaughn answers with one place and a reason.</p>

        @if (! $canAsk)
            <p class="muted">You are not on a plan yet. You can still save an ask — it lands as a draft until a $5 pick credit or an unlimited plan is active.</p>
        @endif

        <form method="POST" action="{{ route('asks.store') }}">
            @csrf

            <label for="city">City</label>
            <select name="city" id="city">
                @foreach ($options['cities'] as $city)
                    <option value="{{ $city }}" {{ $profile->city === $city ? 'selected' : '' }}>{{ $city }}</option>
                @endforeach
            </select>

            <label for="occasion">Occasion</label>
            <select name="occasion" id="occasion">
                @foreach ($options['occasions'] as $occasion)
                    <option value="{{ $occasion }}">{{ $occasion }}</option>
                @endforeach
            </select>

            <label for="budget_band">Budget band</label>
            <select name="budget_band" id="budget_band">
                @foreach ($options['budget_bands'] as $band)
                    <option value="{{ $band }}" {{ $profile->budget_preference === $band ? 'selected' : '' }}>{{ $band }}</option>
                @endforeach
            </select>

            <label for="vibe">Vibe</label>
            <select name="vibe" id="vibe">
                @foreach ($options['vibes'] as $vibe)
                    <option value="{{ $vibe }}">{{ $vibe }}</option>
                @endforeach
            </select>

            <label for="dietary_need">Dietary need</label>
            <select name="dietary_need" id="dietary_need">
                @foreach ($options['dietary_needs'] as $need)
                    <option value="{{ $need }}" {{ $profile->dietary_need === $need ? 'selected' : '' }}>{{ $need }}</option>
                @endforeach
            </select>

            <label for="time_available">Time available</label>
            <select name="time_available" id="time_available">
                @foreach ($options['times'] as $time)
                    <option value="{{ $time }}">{{ $time }}</option>
                @endforeach
            </select>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button accent">Submit the ask</button>
                <a class="button secondary" href="{{ route('dashboard') }}">Back</a>
            </div>
        </form>
    </div>
@endsection
