@extends('layout')

@section('content')
    <section class="login">
        <h1>Sign in to {{ config('theme.name') }}</h1>
        <p>Sign-in uses WorkOS AuthKit through the shared Albert Pass application. There is no separate password for this app.</p>

        <form action="{{ route('auth.start') }}" method="get">
            <button type="submit" class="button">Continue with Albert Pass</button>
        </form>

        <p class="muted">Visitors can still browse the places without an account.</p>
    </section>
@endsection
