@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <h1>Settings</h1>

    <div class="card">
        <h2>Profile</h2>
        <p class="muted">Your email is managed by Albert Pass sign-in and is read-only here.</p>
        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            <label for="name">Display name</label>
            <input type="text" id="name" name="name" value="{{ $user->name }}" required>

            <label for="email">Email</label>
            <input type="email" id="email" value="{{ $user->email }}" readonly>

            <div class="row" style="margin-top:14px">
                <button type="submit" class="button">Save</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Billing history</h2>
        @if ($orders->isEmpty())
            <p class="muted">No Stripe orders yet.</p>
        @else
            <table>
                <tr><th>Product</th><th>Amount</th><th>Status</th><th>Date</th></tr>
                @foreach ($orders as $order)
                    <tr>
                        <td>{{ $order->product->name }}</td>
                        <td>{{ number_format($order->amount_cents / 100, 2) }}</td>
                        <td><span class="badge {{ $order->status }}">{{ $order->status }}</span></td>
                        <td>{{ $order->created_at->format('Y-m-d') }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Licenses</h2>
        <p class="muted">{{ $licenses->count() }} license(s) on this account.</p>
        <div class="row">
            <a class="button secondary" href="{{ route('licenses.index') }}">My licenses</a>
            <form class="inline" method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="button secondary">Sign out</button>
            </form>
        </div>
    </div>
@endsection
