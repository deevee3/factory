@extends('layouts.app')

@section('content')
    <div class="card">
        <h2>{{ config('theme.name') }}</h2>
        @if (config('theme.tagline'))
            <p>{{ config('theme.tagline') }}</p>
        @endif
        <p class="muted">This is the starter kit's landing page. Replace this copy with the app's own story — what it does, who it is for, and what happens after sign-up.</p>
        <div class="row" style="margin-top: 16px;">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Go to dashboard</a>
            @else
                <a class="button" href="{{ route('login') }}">Sign in</a>
            @endauth
        </div>
    </div>

    <div class="card">
        <h2>Already built in</h2>
        <p>Sign-in through WorkOS AuthKit — email, social login, magic links, passkeys, and SSO.</p>
        <p>Billing through Stripe Cashier — subscriptions, Stripe Checkout, and the billing portal.</p>
        <p>Shared database on the iMac — this app's tables live in their own schema, so apps sharing one database never collide.</p>
        <p>Branding from the theme config — name, logo, colors, and fonts come from the preproduction branding step.</p>
    </div>
@endsection
