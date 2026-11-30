<?php

namespace App\Providers;

use App\Models\BillingEvent;
use App\Models\Org;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Events\WebhookReceived;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * Stripe webhooks arrive at POST /stripe/webhook and are verified by
     * Cashier, which dispatches WebhookReceived for every payload. Hearthline
     * has no recurring subscription, so the app's own billing rules (license
     * status and the home_anchor_billing_events audit trail) live here.
     *
     * Orgs are matched by the Stripe customer id stored in home_anchor_orgs.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event) {
            $payload = $event->payload;
            $type = $payload['type'] ?? '';
            $object = $payload['data']['object'] ?? [];

            if (! in_array($type, ['payment_intent.succeeded', 'payment_intent.payment_failed', 'refund.created'], true)) {
                return;
            }

            $customerId = (string) ($object['customer'] ?? '');

            if ($customerId === '') {
                return;
            }

            $org = Org::where('stripe_customer_id', $customerId)->first();

            if (! $org) {
                return;
            }

            $status = match ($type) {
                'payment_intent.succeeded' => 'succeeded',
                'payment_intent.payment_failed' => 'failed',
                'refund.created' => 'refunded',
            };

            BillingEvent::create([
                'org_id' => $org->id,
                'stripe_event_id' => (string) ($object['id'] ?? $type),
                'event_type' => $type,
                'amount' => $object['amount'] ?? null,
                'status' => $status,
            ]);

            // A successful payment unlocks paid features; a failed or refunded
            // one returns the org to Pilot Org limits.
            $org->update([
                'license_status' => $status === 'succeeded' ? 'paid' : 'trial',
            ]);
        });
    }
}
