@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h2>Sign in to {{ config('theme.name') }}</h2>
        <p class="muted">Sign-in runs through Albert Pass (WorkOS AuthKit): email, social login,
            magic links, passkeys, and SSO. No password is stored here. After sign-in, CareLoop
            creates your household workspace.</p>

        @if ($workosConfigured)
            <div class="row" style="margin-top: 16px;">
                <a class="button" href="{{ route('auth.start') }}">Continue with Albert Pass</a>
                <a class="button secondary" href="{{ route('home') }}">Back to home</a>
            </div>
        @else
            <p class="flash error">Sign-in is not configured yet. Set <code>WORKOS_CLIENT_ID</code>
                and <code>WORKOS_API_KEY</code> in this app's <code>.env</code>, and register
                <code>{{ config('workos.redirect_url') }}</code> as a redirect under the shared
                Albert Pass WorkOS application. Until then, checkout and care data stay closed.</p>
        @endif
    </div>
@endsection
