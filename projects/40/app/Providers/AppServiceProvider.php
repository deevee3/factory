<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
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
     * Cashier handles POST /stripe/webhook itself (subscriptions, invoices).
     * Tether's own plan state — plan, subscription_status, expiry — is
     * synced from the same webhook payloads through Cashier's WebhookReceived
     * event, which is the documented place for per-app webhook handling.
     *
     * Syncing is a bypass: if it fails, the webhook still returns 200 and the
     * delivery is not affected, but the reason is logged.
     */
    public function boot(): void
    {
        config(['tether.booted' => true]);
        Event::listen(WebhookReceived::class, function (WebhookReceived $event) {
            try {
                $this->syncSubscriptionState($event->payload);
            } catch (\Throwable $e) {
                Log::warning('Tether: could not sync Stripe subscription state: '.$e->getMessage());
            }
        });
    }

    /**
     * PRD "Billing" event table:
     *   checkout.completed          -> customer/subscription state created
     *   customer.subscription.created -> Pilot, paid features unlocked
     *   customer.subscription.updated -> sync plan, status and expiry
     *   customer.subscription.deleted -> Free, paid features off
     *   invoice.payment_failed       -> past_due, billing notice shown
     */
    private function syncSubscriptionState(array $payload): void
    {
        $type = $payload['type'] ?? '';
        $data = $payload['data']['object'] ?? [];

        if (! in_array($type, [
            'checkout.session.completed',
            'customer.subscription.created',
            'customer.subscription.updated',
            'customer.subscription.deleted',
            'invoice.payment_failed',
        ], true)) {
            return;
        }

        $customerId = $data['customer'] ?? null;

        if (! $customerId) {
            return;
        }

        $user = User::where('stripe_id', $customerId)->first();

        if (! $user) {
            return;
        }

        if ($type === 'customer.subscription.deleted') {
            $user->update([
                'plan' => 'free',
                'subscription_status' => 'canceled',
                'subscription_expires_at' => isset($data['ended_at'])
                    ? Carbon::createFromTimestamp($data['ended_at'])
                    : Carbon::now(),
            ]);

            return;
        }

        if ($type === 'invoice.payment_failed') {
            $user->update(['subscription_status' => 'past_due']);

            return;
        }

        $status = $data['status'] ?? 'active';
        $paid = in_array($status, ['active', 'trialing'], true);

        $expiresAt = null;

        foreach (['current_period_end', 'trial_end', 'ended_at'] as $key) {
            if (isset($data[$key])) {
                $expiresAt = Carbon::createFromTimestamp((int) $data[$key]);
                break;
            }
        }

        $user->update([
            'plan' => $paid ? 'pilot' : 'free',
            'subscription_status' => $status,
            'subscription_expires_at' => $expiresAt,
        ]);
    }
}
