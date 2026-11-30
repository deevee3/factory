@extends('layouts.app')

@section('title', 'Pilot sign-up')

@section('content')
    <h1>Sign the pilot</h1>

    @if ($pilot)
        <div class="card">
            <p class="price">{{ $pilot->priceFormatted() }} — one time</p>
            <p>{{ $pilot->description }}</p>
        </div>

        <div class="card">
            <form method="POST" action="{{ route('pilot.signup') }}">
                @csrf
                <label for="buyer_name">Buyer name</label>
                <input type="text" id="buyer_name" name="buyer_name" value="{{ old('buyer_name', auth()->user()->name) }}" required>

                <label for="buyer_email">Buyer email</label>
                <input type="email" id="buyer_email" name="buyer_email" value="{{ old('buyer_email', auth()->user()->email) }}" required>

                <div class="row" style="margin-top:14px">
                    <button type="submit" class="button accent">{{ $pilotCtaLabel }}</button>
                </div>
            </form>
            <p class="muted" style="margin-top:10px">
                This opens Stripe Checkout for the one-time {{ $pilot->priceFormatted() }} pilot charge.
                The pilot signup is recorded as paid only when Stripe reports the payment.
            </p>
        </div>
    @else
        <div class="card">
            <p>The pilot offer is not published yet. An admin can publish it in the admin catalog.</p>
        </div>
    @endif
@endsection
