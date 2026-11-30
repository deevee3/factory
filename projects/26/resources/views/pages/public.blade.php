@extends('layouts.app')

@section('title', $page->title)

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

        <div class="row">
            <form method="POST" action="{{ route('page.contact', $page->slug) }}">
                @csrf
                <button type="submit" class="button">Contact</button>
            </form>
            <button type="button" class="button secondary"
                    onclick="navigator.clipboard.writeText('{{ route('page.public', $page->slug) }}')">Copy link</button>
        </div>
        <p class="muted">{{ $views }} views · {{ $clicks }} contact clicks</p>
    </div>
@endsection
