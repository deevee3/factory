@extends('layouts.app')

@section('title', 'Admin licenses')

@section('content')
    <h1>Admin licenses</h1>
    <p class="muted">Revoke, refund, or reissue. Revoked licenses stop serving downloads immediately.</p>

    @if ($licenses->isEmpty())
        <div class="card">
            <p>No licenses issued yet. A paid Stripe order issues one.</p>
        </div>
    @else
        <div class="card">
            <table>
                <tr><th>Key</th><th>Buyer</th><th>Product</th><th>Status</th><th>Issued</th><th>Actions</th></tr>
                @foreach ($licenses as $license)
                    <tr>
                        <td class="key">{{ $license->license_key }}</td>
                        <td>{{ $license->user->name }}<br><span class="muted">{{ $license->user->email }}</span></td>
                        <td>{{ $license->product->name }}</td>
                        <td><span class="badge {{ $license->status }}">{{ $license->status }}</span></td>
                        <td>{{ $license->issued_at->format('Y-m-d') }}</td>
                        <td>
                            <div class="row">
                                <form class="inline" method="POST" action="{{ route('admin.licenses.revoke', $license->id) }}">
                                    @csrf
                                    <button type="submit" class="button danger">Revoke</button>
                                </form>
                                <form class="inline" method="POST" action="{{ route('admin.licenses.refund', $license->id) }}">
                                    @csrf
                                    <button type="submit" class="button secondary">Refund + revoke</button>
                                </form>
                                <form class="inline" method="POST" action="{{ route('admin.licenses.reissue', $license->id) }}">
                                    @csrf
                                    <button type="submit" class="button secondary">Reissue</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>

        <div class="card">
            <h2>License events</h2>
            <table>
                <tr><th>License</th><th>Event</th><th>When</th></tr>
                @foreach ($licenses as $license)
                    @foreach ($license->events as $event)
                        <tr>
                            <td><a href="{{ route('admin.licenses.index') }}">{{ $license->license_key }}</a></td>
                            <td>{{ $event->event_type }}</td>
                            <td>{{ $event->created_at->format('Y-m-d H:i') }}</td>
                        </tr>
                    @endforeach
                @endforeach
            </table>
        </div>
    @endif
@endsection
