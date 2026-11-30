@extends('layouts.app')

@section('title', 'Help')

@section('content')
    <div class="card">
        <h1>How HoldKeeper works</h1>

        <h3>What the agent does</h3>
        <p>A HoldKeeper staff member calls the provider you named, waits on hold, follows the
            IVR, and writes down what happened line by line. The transcript, the outcome, and
            any receipt or confirmation number end up on your task page and in your outcome inbox.</p>

        <h3>What you have to provide</h3>
        <ul>
            <li>The provider name and a phone number — an agent cannot call without it.</li>
            <li>Account or reference number when you have it; if you do not, the agent flags
                the task and asks you to supply or upload it.</li>
            <li>The outcome you want and any constraints (for example, "no plan above $60/mo").</li>
        </ul>

        <h3>How payment works</h3>
        <p>Stripe handles checkout: $5 for one completed call, or $19 per month for up to three.
            Credits are granted when Stripe confirms the payment. A task stays a draft until you
            have a credit. If a payment fails, nothing is queued and the billing page shows a
            retry button. If an agent cannot complete a call, the credit comes back to you.</p>

        <h3>How outcomes are delivered</h3>
        <p>The agent records the outcome and attaches the receipt, confirmation, or bill PDF.
            You download it from the Attachments page, approve or reject any offer the agent
            reports, and mark the task resolved when you are done with it.</p>

        <div class="row" style="margin-top: 16px;">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Go to dashboard</a>
            @else
                <a class="button" href="{{ route('login') }}">Sign in</a>
            @endauth
        </div>
    </div>
@endsection
