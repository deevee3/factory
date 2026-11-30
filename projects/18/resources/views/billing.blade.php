@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h2>Plans</h2>
        <table>
            <thead>
                <tr><th>Plan</th><th>Price</th><th>Access</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>Free member</td>
                    <td>$0</td>
                    <td>Join an active room with an invite code; read, post, reply.</td>
                </tr>
                @foreach ($plans as $key => $plan)
                    <tr>
                        <td>{{ $plan['label'] }}</td>
                        <td>{{ $plan['price'] }}</td>
                        <td>{{ $plan['access'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if (! $billingConfigured)
            <p class="muted">Billing is not set up yet: the Stripe keys and this app's own Price ID in .env are still placeholders. Subscribe stays off until they are real.</p>
        @endif
    </div>

    <div class="card">
        <h2>Subscription</h2>
        <p>
            Stripe status:
            <span class="badge {{ $subscription ? $subscription->stripe_status : 'inactive' }}">
                {{ $subscription ? $subscription->stripe_status : 'none' }}
            </span>
        </p>

        <div class="row" style="margin-top: 12px;">
            <form method="POST" action="{{ route('billing.subscribe') }}">
                @csrf
                <input type="hidden" name="plan" value="host_room">
                <button type="submit" class="button" @if (! $billingConfigured) disabled @endif>Subscribe $9/mo</button>
            </form>
            <form method="POST" action="{{ route('billing.cancel') }}">
                @csrf
                <button type="submit" class="button secondary">Cancel</button>
            </form>
            <form method="POST" action="{{ route('billing.portal') }}">
                @csrf
                <button type="submit" class="button secondary" @if (! $billingConfigured) disabled @endif>Retry payment</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h2>Your rooms</h2>
        @if ($rooms->isEmpty())
            <p class="muted">No room yet. Subscribing creates one and turns it on when Stripe confirms the payment.</p>
        @else
            <table>
                <thead>
                    <tr><th>Room</th><th>Room status</th><th>Invite code</th></tr>
                </thead>
                <tbody>
                    @foreach ($rooms as $room)
                        <tr>
                            <td><a href="{{ route('rooms.feed', $room) }}">{{ $room->title }}</a></td>
                            <td><span class="badge {{ $room->status }}">{{ $room->status }}</span></td>
                            <td><span class="code">{{ $room->invite_code }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Invoices and billing status</h2>
        @if ($records->isEmpty())
            <p class="muted">No billing records yet — den_rooms_billing is empty for this account.</p>
        @else
            <table>
                <thead>
                    <tr><th>Room</th><th>Plan</th><th>Status</th><th>Next due</th><th>Stripe subscription</th></tr>
                </thead>
                <tbody>
                    @foreach ($records as $record)
                        <tr>
                            <td>{{ $record->room?->title ?? 'deleted room' }}</td>
                            <td>{{ $record->plan }}</td>
                            <td><span class="badge {{ $record->status }}">{{ $record->status }}</span></td>
                            <td>{{ $record->next_due_at ? $record->next_due_at->toDateString() : '—' }}</td>
                            <td>{{ $record->stripe_subscription_id ?? 'pending' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
