@extends('layouts.app')

@section('title', 'Recommendation library')

@section('content')
    <div class="card">
        <h2>Recommendation library</h2>
        <p class="muted">These are the rows the matcher reads. Editing a row changes future matching immediately.</p>
    </div>

    @foreach ($recommendations as $row)
        <div class="card">
            <h2>{{ $row->pick_name }}</h2>
            <form method="POST" action="{{ route('library.update', $row) }}">
                @csrf
                @method('PUT')
                <div class="row">
                    <input type="text" name="city" value="{{ $row->city }}" aria-label="City">
                    <input type="text" name="occasion" value="{{ $row->occasion }}" aria-label="Occasion">
                    <input type="text" name="budget_band" value="{{ $row->budget_band }}" aria-label="Budget band">
                    <input type="text" name="vibe" value="{{ $row->vibe }}" aria-label="Vibe">
                    <input type="text" name="dietary_need" value="{{ $row->dietary_need }}" aria-label="Dietary need">
                </div>
                <label for="pick-{{ $row->id }}">Pick</label>
                <input type="text" id="pick-{{ $row->id }}" name="pick_name" value="{{ $row->pick_name }}">
                <label for="reason-{{ $row->id }}">Reason</label>
                <textarea id="reason-{{ $row->id }}" name="reason" rows="3">{{ $row->reason }}</textarea>
                <input type="hidden" name="source_recommendation_id" value="{{ $row->id }}">
                <div class="row" style="margin-top: 12px;">
                    <button type="submit" class="button">Save</button>
                    <button type="submit" class="button danger" form="delete-{{ $row->id }}">Remove</button>
                </div>
            </form>
            <form id="delete-{{ $row->id }}" method="POST" action="{{ route('library.destroy', $row) }}">
                @csrf
                @method('DELETE')
            </form>
        </div>
    @endforeach

    <div class="card">
        <h2>Add a recommendation</h2>
        <form method="POST" action="{{ route('library.store') }}">
            @csrf
            <div class="row">
                <input type="text" name="city" placeholder="City" value="Cincinnati">
                <input type="text" name="occasion" placeholder="Occasion" value="Dinner">
                <input type="text" name="budget_band" placeholder="Budget band" value="$25–50">
                <input type="text" name="vibe" placeholder="Vibe" value="Casual">
                <input type="text" name="dietary_need" placeholder="Dietary need" value="None">
            </div>
            <label for="new-pick">Pick</label>
            <input type="text" id="new-pick" name="pick_name" placeholder="One place">
            <label for="new-reason">Reason</label>
            <textarea id="new-reason" name="reason" rows="3" placeholder="Why this one"></textarea>
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button accent">Add to the table</button>
            </div>
        </form>
    </div>
@endsection
