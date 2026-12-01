@extends('layouts.app')

@section('title', 'Template pack')

@section('content')
    <h1>Freelancer Pricing Template pack</h1>
    <p class="muted">The proposal template and the rate worksheet. Downloads open once Stripe
        marks your order paid.</p>

    @if ($order)
        <div class="card">
            <h2>Unlocked</h2>
            <p class="muted">Order <span class="mono">{{ $order->stripe_order_id ?: '#'.$order->id }}</span>
                — paid <span class="number">${{ number_format($order->amount, 2) }}</span>.
                Downloads recorded: <span class="number">{{ $downloads }}</span>.</p>
            <table>
                <thead>
                    <tr>
                        <th>File</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($files as $name => $label)
                        <tr>
                            <td>{{ $label }} <span class="mono muted">{{ $name }}</span></td>
                            <td>
                                <a class="button" href="{{ route('templates.download', $name) }}">Download</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="card">
            <h2>Locked</h2>
            <p class="muted">You have not paid for the pack yet. It is <span class="number">$19</span>
                one-time, and Stripe unlocks it immediately after checkout.</p>
            <div class="row" style="margin-top: 12px;">
                <form class="inline" method="POST" action="{{ route('templates.buy') }}">
                    @csrf
                    <button type="submit" class="button" @if (! $configured) disabled @endif>Buy template</button>
                </form>
                <a class="button secondary" href="{{ route('calculator') }}">Run the calculator first</a>
            </div>
            @if (! $configured)
                <p class="muted">Stripe is not configured yet, so checkout stays off. Set
                    <span class="mono">STRIPE_KEY</span>, <span class="mono">STRIPE_SECRET</span> and
                    <span class="mono">STRIPE_PRICE_TEMPLATE_PACK</span> in .env.</p>
            @endif
        </div>
    @endif
@endsection
