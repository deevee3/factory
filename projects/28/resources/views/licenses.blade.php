@extends('layouts.app')

@section('title', 'My licenses')

@section('content')
    <h1>My licenses</h1>
    <p class="muted">Keys issued by Stripe, installer downloads served from our own machine.</p>

    @if ($licenses->isEmpty())
        <div class="card">
            <p>No licenses yet. Buy the starter pack or sign the pilot to get one.</p>
            <div class="row" style="margin-top:12px">
                <a class="button accent" href="{{ route('catalog.index') }}">Browse the catalog</a>
            </div>
        </div>
    @else
        @foreach ($licenses as $license)
            <div class="card">
                <span class="label">{{ $license->product->kind === 'pilot' ? 'Pilot' : 'Starter pack' }}</span>
                <h2>{{ $license->product->name }} <span class="badge {{ $license->status }}">{{ $license->status }}</span></h2>
                <p class="key">{{ $license->license_key }}</p>
                <p class="muted">Issued {{ $license->issued_at->format('Y-m-d') }}
                    @if ($license->revoked_at) · revoked {{ $license->revoked_at->format('Y-m-d') }} @endif</p>

                @if ($license->isActive())
                    <div class="row" style="margin-top:10px">
                        <a class="button accent" href="{{ route('download', $license->download_token) }}">Download installer</a>
                    </div>
                    <p class="muted">
                        Link expires {{ $license->downloads->first()?->expires_at?->format('Y-m-d') ?? 'never' }}.
                        {{ $trustLabel }}
                    </p>
                @else
                    <p class="muted">Download access for this license is closed.</p>
                @endif

                <p class="muted">One-time license — nothing to renew. Support: {{ config('mail.from.address') }} — include this license key.</p>
            </div>
        @endforeach
    @endif
@endsection
