@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h2>Sign in to {{ config('theme.name') }}</h2>
        <p class="muted">One account for every tool. Sign in with Albert Pass — email, social
            login, magic links, and passkeys. No password is stored here.</p>
        <div class="row" style="margin-top: 16px;">
            <a class="button" href="{{ route('auth.start') }}">Sign in with Albert Pass</a>
            <a class="button secondary" href="{{ route('home') }}">Back to the tools</a>
        </div>
        <p class="muted" style="margin-top: 14px;">The calculator works without an account;
            signing in saves your calculations and unlocks the template pack after purchase.</p>
    </div>
@endsection
