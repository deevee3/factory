@extends('layouts.app')

@section('title', 'Pricing')

@section('content')
    <div class="card">
        <h2>What you pay, and what it unlocks</h2>
        <table>
            <tr><th>Plan</th><th>Price</th><th>What it unlocks</th></tr>
            @foreach ($plans as $plan)
                <tr>
                    <td>{{ $plan->name }}</td>
                    <td>{{ $plan->price() }} @if ($plan->price_cents > 0) one-time @endif</td>
                    <td>
                        @if ($plan->name === 'Free')
                            One draft, one published page, the editor, rules, settings
                        @elseif ($plan->name === 'Template')
                            Copy review, plain template, export HTML, more pages
                        @else
                            Build brief, copy review, plain template, export HTML, more pages
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>
        <p class="muted">Checkout runs through Stripe. Plan prices come from this app's Stripe products and Price IDs in <code>.env</code>.</p>
        @auth
            <div class="row"><a class="button" href="{{ route('billing') }}">Billing</a></div>
        @else
            <div class="row"><a class="button" href="{{ route('login') }}">Sign in to buy a plan</a></div>
        @endauth
    </div>
@endsection
