@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h2>Sign in to {{ config('theme.name') }}</h2>
        <p class="muted">
            Sign-in runs through Albert Pass (WorkOS AuthKit) — the one WorkOS application every
            factory app shares. This app registers only its own callback URL under it; there is no
            separate OnlyHere account and no password stored here.
        </p>
        <div class="row" style="margin-top: 16px;">
            <a class="button" href="{{ route('auth.start') }}">Continue with Albert Pass</a>
            <a class="button secondary" href="{{ route('home') }}">Back to the directory</a>
        </div>
        <p class="muted">You can browse the whole directory without signing in. Saving, submitting,
        and featuring a listing need an account.</p>
    </div>
@endsection
