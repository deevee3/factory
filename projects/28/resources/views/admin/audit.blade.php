@extends('layouts.app')

@section('title', 'Admin audit')

@section('content')
    <h1>Admin audit</h1>
    <p class="muted">Product changes, license revocations and downloads, and failed Stripe payments.</p>

    <div class="card">
        <h2>Counts</h2>
        <table>
            <tr><th>Paid orders</th><th>Downloads served</th><th>Revocations</th><th>Admin changes</th></tr>
            <tr>
                <td>{{ $counts['starter_pack_orders'] }}</td>
                <td>{{ $counts['downloads'] }}</td>
                <td>{{ $counts['revocations'] }}</td>
                <td>{{ $counts['admin_changes'] }}</td>
            </tr>
        </table>
    </div>

    <div class="card">
        <h2>Admin actions</h2>
        @if ($actions->isEmpty())
            <p class="muted">No admin changes recorded yet.</p>
        @else
            <table>
                <tr><th>When</th><th>Admin</th><th>Action</th><th>Target</th><th>Note</th></tr>
                @foreach ($actions as $action)
                    <tr>
                        <td>{{ $action->created_at->format('Y-m-d H:i') }}</td>
                        <td>{{ $action->admin?->email ?: '—' }}</td>
                        <td>{{ $action->action }}</td>
                        <td>
                            @if ($action->target_id)
                                <a href="{{ route('admin.catalog.index') }}">#{{ $action->target_id }}</a>
                            @else
                                —
                            @endif
                        </td>
                        <td class="muted">{{ $action->note }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>

    <div class="card">
        <h2>License events</h2>
        @if ($events->isEmpty())
            <p class="muted">No license events yet.</p>
        @else
            <table>
                <tr><th>When</th><th>Event</th><th>License</th><th>Product</th></tr>
                @foreach ($events as $event)
                    <tr>
                        <td>{{ $event->created_at->format('Y-m-d H:i') }}</td>
                        <td>{{ $event->event_type }}</td>
                        <td><a href="{{ route('admin.licenses.index') }}">{{ $event->license?->license_key ?: '—' }}</a></td>
                        <td>{{ $event->license?->product?->name ?: '—' }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Failed payments</h2>
        @if ($failedOrders->isEmpty())
            <p class="muted">No failed Stripe payments recorded.</p>
        @else
            <table>
                <tr><th>Product</th><th>Amount</th><th>Stripe reference</th><th>When</th></tr>
                @foreach ($failedOrders as $order)
                    <tr>
                        <td>{{ $order->product->name }}</td>
                        <td>{{ number_format($order->amount_cents / 100, 2) }}</td>
                        <td class="muted">{{ $order->stripe_payment_intent_id ?: '—' }}</td>
                        <td>{{ $order->created_at->format('Y-m-d H:i') }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>
@endsection
