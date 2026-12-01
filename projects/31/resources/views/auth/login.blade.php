@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h2>Sign in to {{ config('theme.name') }}</h2>
        <p class="muted">Sign-in runs through Albert Pass (WorkOS AuthKit) — the one WorkOS application every
            factory app shares. This app registers only its own callback URL under Albert Pass. No password is
            stored here.</p>
        <div class="row" style="margin-top: 16px;">
            <a class="button" href="{{ route('auth.start') }}">Continue with Albert Pass</a>
            <a class="button secondary" href="{{ route('home') }}">Back to home</a>
        </div>
        <p class="muted">If WorkOS keys are not in <code>.env</code> yet, this page says so instead of sending you
            to a WorkOS error — that is the missing-credentials path, not an app bug.</p>
    </div>
@endsection
