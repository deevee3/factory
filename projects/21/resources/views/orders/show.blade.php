@extends('layouts.app')

@section('title', 'Order confirmation')

@section('content')
    <div class="card">
        <h2>Order {{ $order->id }} — {{ $order->artifact?->title ?? 'artifact withdrawn' }}</h2>
        <p class="label">Stripe payment status: {{ $order->status }}</p>
        <p>{{ $order->amountDollars() }} · placed {{ $order->created_at->toDateString() }}</p>
        @if ($order->stripe_payment_intent_id)
            <p class="muted">Stripe payment intent: {{ $order->stripe_payment_intent_id }}</p>
        @else
            <p class="muted">Stripe has not confirmed this payment yet. The status updates when Stripe sends the webhook.</p>
        @endif

        @if ($order->status === 'failed')
            <div class="row" style="margin-top: 12px;">
                <form method="POST" action="{{ route('orders.retry', $order) }}">
                    @csrf
                    <button type="submit" class="button">Try the purchase again</button>
                </form>
            </div>
        @endif
    </div>

    <div class="card">
        <h2>Provenance packet</h2>
        <table>
            <thead><tr><th>Signal</th><th>Evidence</th></tr></thead>
            <tbody>
                @foreach ($signals as $signal)
                    <tr>
                        <td>{{ ucfirst(str_replace('_', ' ', $signal->signal_type)) }}</td>
                        <td>{{ $signal->evidence_text }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="row" style="margin-top: 12px;">
            <span class="score">{{ $score?->score ?? 0 }}</span>
            <span class="badge {{ $score?->badgeClass() ?? 'none' }}">{{ $score?->badge ?? 'Not enough proof' }}</span>
        </div>
    </div>

    @if ($certificate)
        <div class="card">
            <h2>{{ $certificate->title }}</h2>
            <pre style="white-space: pre-wrap;">{{ $certificate->body }}</pre>
            <div class="row" style="margin-top: 12px;">
                <a class="button" href="{{ route('orders.packet', $order) }}">Download printable packet</a>
            </div>
        </div>
    @else
        <div class="card">
            <p class="muted">The certificate is written when Stripe confirms the payment.</p>
        </div>
    @endif
@endsection
