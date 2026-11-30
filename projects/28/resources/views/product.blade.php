@extends('layouts.app')

@section('title', $product->name)

@section('content')
    <div class="card">
        <span class="label">{{ $product->kind === 'pilot' ? 'Pilot' : 'Starter pack' }}</span>
        <h1>{{ $product->name }}</h1>
        <p class="price">{{ $product->priceFormatted() }} — one time, no renewal</p>
        <p>{{ $product->description }}</p>
    </div>

    <div class="card">
        <h2>What is included</h2>
        @if ($tools->isEmpty())
            <p class="muted">No tool slots listed yet.</p>
        @else
            <ul class="tools">
                @foreach ($tools as $tool)
                    <li>{{ $tool->tool_name }}</li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card">
        <h2>System requirements</h2>
        <p>{{ $product->system_requirements ?: 'Any recent macOS or Linux machine.' }}</p>
    </div>

    <div class="card">
        <h2>License terms</h2>
        <p>{{ $product->license_type === 'one_time' ? 'One-time license' : ucfirst($product->license_type) }}.
           The license is issued to your account and stays valid on the machines you own.</p>
        <p class="label">{{ $trustLabel }}</p>
        <p class="muted">Installer files are served from our own machine through a tokenized download link.</p>
    </div>

    <div class="card">
        @auth
            <div class="row">
                <form method="POST" action="{{ route('checkout.buy', $product->id) }}">
                    @csrf
                    <button type="submit" class="button accent">Get the starter pack</button>
                </form>
                @if ($product->kind === 'pilot')
                    <a class="button secondary" href="{{ route('pilot') }}">Sign pilot</a>
                @endif
            </div>
            <p class="muted" style="margin-top:10px">
                Stripe Checkout opens for this one-time charge. After it clears, your license key
                and download link appear under My licenses.
            </p>
        @else
            <p><a href="{{ route('login') }}">Sign in</a> to buy this pack.</p>
        @endauth
    </div>
@endsection
