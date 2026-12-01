@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h2>Sign in to {{ config('theme.name') }}</h2>
        <p class="muted">Sign-in runs through Albert Pass (WorkOS AuthKit) — the shared
            factory sign-in. This app registers only its own callback URL,
            <code>{{ config('workos.redirect_url') }}</code>, under the one Albert Pass
            WorkOS application. No password is stored here.</p>
        <div class="row" style="margin-top: 16px;">
            <a class="button" href="{{ route('auth.start') }}">Continue with Albert Pass</a>
            <a class="button secondary" href="{{ route('home') }}">Back to the sample plan</a>
        </div>
        <p class="muted">Sign-in is live once <code>WORKOS_CLIENT_ID</code> and
            <code>WORKOS_API_KEY</code> are set in <code>.env</code> and this app's callback
            URL is registered under Albert Pass.</p>
    </div>

    <div class="card">
        <h2>Not signed in yet? Here is the demo sample</h2>
        <table>
            <thead><tr><th>Name</th><th>Path</th><th>Why</th><th>Rough income</th></tr></thead>
            <tbody>
                @foreach ($samples as $sample)
                    <tr>
                        <td>{{ $sample->label }}</td>
                        <td>{{ $sample->path?->name }}</td>
                        <td>{{ $sample->matched_rule_label }}</td>
                        <td>${{ number_format($sample->income_estimate) }}/mo (estimate)</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
