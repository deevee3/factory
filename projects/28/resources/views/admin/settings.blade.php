@extends('layouts.app')

@section('title', 'Admin settings')

@section('content')
    <h1>Admin settings</h1>
    <p class="muted">Stripe product and price IDs for this app, download expiry, and the admin email.
        These live in the shared database and are read by checkout and the download route.</p>

    <div class="card">
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @method('PUT')

            <label for="sp">Starter Pack Stripe product ID</label>
            <input type="text" id="sp" name="stripe_product_starter_pack" value="{{ $settings['stripe_product_starter_pack'] }}">

            <label for="pp">Starter Pack Stripe price ID</label>
            <input type="text" id="pp" name="stripe_price_starter_pack" value="{{ $settings['stripe_price_starter_pack'] }}">

            <label for="pi">Pilot Stripe product ID</label>
            <input type="text" id="pi" name="stripe_product_pilot" value="{{ $settings['stripe_product_pilot'] }}">

            <label for="pip">Pilot Stripe price ID</label>
            <input type="text" id="pip" name="stripe_price_pilot" value="{{ $settings['stripe_price_pilot'] }}">

            <label for="expiry">Download link expiry (days)</label>
            <input type="number" id="expiry" name="download_expiry_days" value="{{ $settings['download_expiry_days'] }}" required>

            <label for="admin">Admin email</label>
            <input type="email" id="admin" name="admin_email" value="{{ $settings['admin_email'] }}">

            <div class="row" style="margin-top:14px">
                <button type="submit" class="button">Save settings</button>
            </div>
        </form>
    </div>
@endsection
