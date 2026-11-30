@extends('layouts.app')

@section('title', 'Preview')

@section('content')
    <div class="card plain-page">
        <h1>{{ $page->title }}</h1>
        @if ($page->offer)
            <p>{{ $page->offer }}</p>
        @endif
        @if ($page->audience)
            <p>Who it is for: {{ $page->audience }}</p>
        @endif
        @if ($page->why)
            <p>Why it matters: {{ $page->why }}</p>
        @endif
        @if ($page->proof)
            <p>{{ $page->proof }}</p>
        @endif
        @if ($page->cta)
            <p>{{ $page->cta }}</p>
        @endif
        @if ($page->contact)
            <p>Contact: {{ $page->contact }}</p>
        @endif
        <p class="muted">This is how the page looks to a visitor.</p>
        <div class="row">
            <a class="button secondary" href="{{ route('pages.edit', $page->id) }}">Back to editor</a>
            <form class="inline" method="POST" action="{{ route('pages.copy-review', $page->id) }}">
                @csrf
                <button type="submit" class="button secondary">Copy review</button>
            </form>
            @if (! $page->isPublished())
                <form class="inline" method="POST" action="{{ route('pages.publish', $page->id) }}">
                    @csrf
                    <button type="submit" class="button">Publish</button>
                </form>
            @endif
            <a class="button secondary" href="{{ route('pages.export', $page->id) }}">Export HTML</a>
            @if ($page->isPublished())
                <a class="button" href="{{ route('page.public', $page->slug) }}">Open published page</a>
            @endif
        </div>
    </div>

    @if ($flags->count() > 0)
        <div class="card">
            <h2>Copy review</h2>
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
        </div>
    @endif
@endsection
