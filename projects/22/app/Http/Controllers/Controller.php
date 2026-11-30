<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /**
     * Stripe is only usable once this app's own keys are in the env. The
     * placeholders shipped in .env.example are not real credentials, so
     * billing stays honest ("Billing isn't set up yet") until they are
     * replaced — no checkout button that would fail.
     */
    protected function billingConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return str_starts_with($key, 'pk_')
            && str_starts_with($secret, 'sk_')
            && ! str_contains($secret, 'your_');
    }

    /**
     * Sign-in goes through the shared Albert Pass WorkOS application. The
     * client ID shipped in .env.example is a placeholder, so the app says so
     * instead of sending the user to WorkOS with an invalid client.
     */
    protected function workosConfigured(): bool
    {
        $clientId = (string) config('workos.client_id');

        return str_starts_with($clientId, 'client_') && ! str_contains($clientId, 'your_');
    }
}
