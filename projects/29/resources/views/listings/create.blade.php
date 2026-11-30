@extends('layouts.app')

@section('title', 'Submit a local-only item')

@section('content')
    <h1>Submit a local-only item</h1>
    <p class="muted">
        OnlyHere Cincinnati is not a marketplace. Tell us where it is and why it cannot work
        anywhere else — the rule tables decide whether it appears in the directory.
    </p>

    <div class="card">
        <form method="POST" action="{{ route('listings.store') }}">
            @csrf

            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="255">

            <label for="location">Location (street, block, or corner)</label>
            <input type="text" id="location" name="location" value="{{ old('location') }}" required maxlength="255">

            <label for="neighborhood">Neighborhood</label>
            <select id="neighborhood" name="neighborhood" required>
                @foreach ($neighborhoods as $neighborhood)
                    <option value="{{ $neighborhood->slug }}" {{ old('neighborhood') === $neighborhood->slug ? 'selected' : '' }}>
                        {{ $neighborhood->name }}
                    </option>
                @endforeach
            </select>

            <label for="why_only_works_here">Why it only works here</label>
            <textarea id="why_only_works_here" name="why_only_works_here" required maxlength="2000">{{ old('why_only_works_here') }}</textarea>

            <label for="evidence">Local-only evidence (what makes it impossible to copy)</label>
            <textarea id="evidence" name="evidence" required maxlength="2000">{{ old('evidence') }}</textarea>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Submit for review</button>
                <a class="button secondary" href="{{ route('directory') }}">Back to the directory</a>
            </div>
        </form>
    </div>
@endsection
