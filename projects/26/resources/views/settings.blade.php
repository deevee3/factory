@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h2>Account settings</h2>
        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <label for="name">Display name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}">

            <label for="contact_email">Contact email shown on your pages</label>
            <input type="email" id="contact_email" name="contact_email" value="{{ old('contact_email', $settings->contact_email ?? $user->email) }}" required>

            <div class="row">
                <button type="submit" class="button">Update contact email</button>
            </div>
        </form>
        <p class="muted">Sign-in and the account email are managed by WorkOS (Albert Pass). Billing status: {{ $settings->billing_status }}.</p>
    </div>

    <div class="card">
        <h2>Sign out</h2>
        <p class="muted">Signing out ends this browser session and clears the session cookie.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="button secondary">Sign out</button>
        </form>
    </div>
@endsection
