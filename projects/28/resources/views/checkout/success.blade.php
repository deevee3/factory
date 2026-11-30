@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
    <h1>Checkout</h1>

    @if ($license)
        <div class="card">
            <h2>Payment complete — you own it</h2>
            <p>{{ $license->product->name }} license issued.</p>
            <p><span class="key">{{ $license->license_key }}</span></p>
            <div class="row" style="margin-top:12px">
                <a class="button accent" href="{{ route('download', $license->download_token) }}">Download the installer</a>
                <a class="button secondary" href="{{ route('licenses.index') }}">My licenses</a>
            </div>
            <p class="muted">The download link is tokenized and expires on
                {{ $license->downloads->first()?->expires_at->format('Y-m-d') }}.</p>
        </div>
    @else
        <div class="card">
            <h2>No license issued yet</h2>
            <p>{{ $error ?? 'Stripe did not confirm this checkout session. If you completed the payment, the webhook will record the order and issue your license.' }}</p>
            <div class="row" style="margin-top:12px">
                <a class="button secondary" href="{{ route('catalog.index') }}">Try again</a>
                <a class="button secondary" href="{{ route('billing.index') }}">Billing</a>
            </div>
        </div>
    @endif
@endsection
