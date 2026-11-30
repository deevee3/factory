@extends('layouts.app')

@section('content')
    <div class="card">
        <h2>{{ config('theme.name') }}</h2>
        <p>{{ config('theme.tagline') }}</p>
        <p>Write one page. Say what you offer, who it is for, why it matters, and how to contact you. No hero image, no funnels, no buzzwords.</p>
        <div class="row">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Go to dashboard</a>
            @else
                <a class="button" href="{{ route('login') }}">Sign in</a>
            @endauth
            <a class="button secondary" href="{{ route('pricing') }}">Pricing</a>
            <a class="button secondary" href="{{ route('rules') }}">Rules</a>
        </div>
    </div>

    @if ($sample)
        <div class="card plain-page">
            <h2>Sample plain page</h2>
            <h1>{{ $sample->title }}</h1>
            <p>{{ $sample->offer }}</p>
            <p>Who it is for: {{ $sample->audience }}</p>
            <p>Why it matters: {{ $sample->why }}</p>
            <p>{{ $sample->proof }}</p>
            <p>{{ $sample->cta }}</p>
            <p>Contact: {{ $sample->contact }}</p>
        </div>
    @endif

    <div class="card">
        <h2>Plans</h2>
        <ul class="list">
            @foreach ($plans as $plan)
                <li>{{ $plan->name }} — {{ $plan->price() }} @if ($plan->price_cents > 0) one-time @endif</li>
            @endforeach
        </ul>
        <p class="muted">Free: one page. Template and Build add copy review, the plain template, the build brief, and HTML export.</p>
    </div>
@endsection
