@extends('layouts.app')

@section('title', 'Account')

@section('content')
    <div class="card">
        <h2>Account settings</h2>
        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <label for="display_name">Display name</label>
            <input type="text" id="display_name" name="display_name" value="{{ old('display_name', $user->name) }}" required>

            <label for="company">Company</label>
            <input type="text" id="company" name="company" value="{{ old('company', $profile->company) }}">

            <label for="contact_email">Contact email</label>
            <input type="email" id="contact_email" name="contact_email" value="{{ old('contact_email', $profile->contact_email) }}">

            <label for="workos_email">WorkOS email</label>
            <input type="email" id="workos_email" value="{{ $user->email }}" readonly>
            <p class="muted">Identity and password live in WorkOS (Albert Pass), not here.</p>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Save changes</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Payment records</h2>
        @if ($payments->isEmpty())
            <p class="muted">No payments recorded for your deliverables.</p>
        @else
            <table>
                <thead><tr><th>Deliverable</th><th>Plan</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                    @foreach ($payments as $payment)
                        <tr>
                            <td>{{ $payment->deliverable?->title ?? '—' }}</td>
                            <td>{{ $payment->plan }}</td>
                            <td>{{ $payment->amountFormatted() }}</td>
                            <td><span class="badge {{ $payment->status }}">{{ $payment->status }}</span></td>
                            <td>{{ $payment->created_at->toDateString() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <p><a href="{{ route('payments.history') }}">Full payment history</a></p>
    </div>

    <div class="card">
        <h2>Sign out</h2>
        <p class="muted">Signing out clears this browser session and the WorkOS session cookie.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="button secondary">Sign out</button>
        </form>
    </div>
@endsection
