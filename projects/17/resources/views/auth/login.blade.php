@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h2>Sign in to {{ config('theme.name') }}</h2>
        <p class="muted">
            Sign-in uses Albert Pass — the shared sign-in for every factory app. WarmSignal registers
            only its own redirect URL with it, so one account works across apps. No password is stored
            here.
        </p>
        <div class="row" style="margin-top: 16px;">
            <a class="button" href="{{ route('auth.start') }}">Continue with Albert Pass</a>
            <a class="button secondary" href="{{ route('home') }}">Back to the sample audit</a>
        </div>
    </div>
@endsection
