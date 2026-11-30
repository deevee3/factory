@extends('layouts.app')

@section('title', 'Edit page')

@section('content')
    <div class="card">
        <h2>{{ $page->title ?: 'Untitled page' }}</h2>
        <p class="muted">Status: {{ $page->status }} @if ($page->slug) · /p/{{ $page->slug }} @endif</p>

        <form method="POST" action="{{ route('pages.save', $page->id) }}">
            @csrf

            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="{{ old('title', $page->title) }}">

            <label for="offer">Offer</label>
            <input type="text" id="offer" name="offer" value="{{ old('offer', $page->offer) }}">

            <label for="audience">Who it is for</label>
            <input type="text" id="audience" name="audience" value="{{ old('audience', $page->audience) }}">

            <label for="why">Why it matters</label>
            <input type="text" id="why" name="why" value="{{ old('why', $page->why) }}">

            <label for="proof">Proof</label>
            <input type="text" id="proof" name="proof" value="{{ old('proof', $page->proof) }}">

            <label for="cta">Call to action</label>
            <input type="text" id="cta" name="cta" value="{{ old('cta', $page->cta) }}">

            <label for="contact">Contact</label>
            <input type="email" id="contact" name="contact" value="{{ old('contact', $page->contact) }}">

            <label for="brief">Brief</label>
            <textarea id="brief" name="brief" rows="4">{{ old('brief', $page->brief) }}</textarea>

            <div class="row">
                <button type="submit" class="button">Save draft</button>
            </div>
        </form>

        <div class="row">
            <a class="button secondary" href="{{ route('pages.preview', $page->id) }}">Preview</a>
            <form class="inline" method="POST" action="{{ route('pages.publish', $page->id) }}">
                @csrf
                <button type="submit" class="button">Publish</button>
            </form>
            <form class="inline" method="POST" action="{{ route('pages.copy-review', $page->id) }}">
                @csrf
                <button type="submit" class="button secondary">Copy review</button>
            </form>
            <a class="button secondary" href="{{ route('pages.export', $page->id) }}">Export HTML</a>
            <form class="inline" method="POST" action="{{ route('pages.delete', $page->id) }}"
                  onsubmit="return confirm('Delete this page?');">
                @csrf
                <button type="submit" class="button danger">Delete</button>
            </form>
        </div>
    </div>

    @if ($flags)
        <div class="card">
            <h2>Copy review</h2>
            @if ($flags->count() === 0)
                <p class="muted">No marketing words flagged. Run "Copy review" to check the fields.</p>
            @else
                <ul class="list">
                    @foreach ($flags as $flag)
                        <li>
                            <span class="flag">{{ $flag->field_name }}: "{{ $flag->banned_word }}"</span>
                            <form class="inline" method="POST" action="{{ route('pages.replace', $page->id) }}">
                                @csrf
                                <input type="hidden" name="field" value="{{ $flag->field_name }}">
                                <input type="hidden" name="word" value="{{ $flag->banned_word }}">
                                <button type="submit" class="button secondary">Replace with "{{ $flag->suggested_word }}"</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
            <p class="muted">Banned words: {{ $banned->pluck('word')->join(', ') }}</p>
            <p class="muted">Allowed words: {{ $allowed->pluck('word')->join(', ') }}</p>
        </div>
    @endif
@endsection
