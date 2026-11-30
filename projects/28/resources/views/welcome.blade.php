@extends('layouts.app')

@section('title', 'Software you actually own')

@section('content')
    <h1>Software you actually own.</h1>
    <p class="muted">
        You are not renting this. Pay once, download the installer, run it on your own
        machine. {{ config('theme.name') }} ships the starter pack as a one-time license —
        no subscription, no renewal notice, no feature paywall after you buy.
    </p>

    <div class="grid">
        @if ($starterPack)
            <div class="card">
                <span class="label">Starter pack</span>
                <h2>{{ $starterPack->name }}</h2>
                <p class="price">{{ $starterPack->priceFormatted() }} — one time</p>
                <p>{{ $starterPack->description }}</p>
                <ul class="tools">
                    @foreach ($tools as $tool)
                        <li>{{ $tool->tool_name }}</li>
                    @endforeach
                </ul>
                <div class="row" style="margin-top:12px">
                    <a class="button accent" href="{{ route('product.show', $starterPack->slug) }}">{{ $ctaLabel }}</a>
                </div>
            </div>
        @endif

        @if ($pilot)
            <div class="card">
                <span class="label">Pilot</span>
                <h2>{{ $pilot->name }}</h2>
                <p class="price">{{ $pilot->priceFormatted() }} — one time</p>
                <p>Sign the pilot and get the pack early, with a license key and the installer files.</p>
                <div class="row" style="margin-top:12px">
                    <a class="button" href="{{ route('pilot') }}">{{ $pilotCtaLabel }}</a>
                </div>
            </div>
        @endif
    </div>

    <div class="card">
        <h2>Why this exists</h2>
        <p>People are exhausted from renting thirty different subscriptions every month.
           Owning the tools you work with is the whole point: it keeps working when the
           server goes down, when the price goes up, or when the company pivots.</p>
        <p class="label">{{ $trustLabel }}</p>
    </div>

    <div class="card">
        <h2>What you get</h2>
        <ul class="tools">
            <li>A license key issued by Stripe the moment the charge clears.</li>
            <li>Installer files served from our own machine, not a cloud tenant.</li>
            <li>A download link that is tokenized and expires — it is yours, not a session.</li>
            <li>No recurring plan. There is nothing to renew.</li>
        </ul>
        <div class="row" style="margin-top:12px">
            <a class="button secondary" href="{{ route('catalog.index') }}">Browse the catalog</a>
        </div>
    </div>
@endsection
