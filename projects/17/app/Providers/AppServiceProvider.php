<?php

namespace App\Providers;

use App\Models\PlanGrant;
use App\Models\User;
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
     * WarmSignal rides the WebhookReceived event Cashier dispatches for every
     * payload, and only touches this app's plan grants: subscribe grants,
     * cancel/refund downgrades. A failure here never affects checkout itself.
     */
    public function boot(): void
    {
        $userFor = function (array $object): ?User {
            $customerId = $object['customer'] ?? $object['customerId'] ?? null;

            if (! $customerId) {
                return null;
            }

            return User::where('stripe_id', $customerId)->first();
        };

        \Illuminate\Support\Facades\Event::listen(WebhookReceived::class, function (WebhookReceived $event) use ($userFor) {
            $payload = $event->payload;
            $object = $payload['data']['object'] ?? [];
            $type = $payload['type'] ?? '';

            $user = $userFor($object);

            if (! $user) {
                return;
            }

            switch ($type) {
                case 'checkout.session.completed':
                    // One-time Audit Pilot payment.
                    if (($object['metadata']['plan'] ?? null) === 'pilot') {
                        PlanGrant::grant($user->id, 'pilot', $object['customer'] ?? null);
                    }
                    break;

                case 'customer.subscription.created':
                case 'customer.subscription.updated':
                    if (($object['status'] ?? 'active') === 'active') {
                        PlanGrant::grant(
                            $user->id,
                            'team',
                            $object['customer'] ?? null,
                            $object['id'] ?? null,
                            isset($object['current_period_end']) ? date('Y-m-d H:i:s', $object['current_period_end']) : null
                        );
                    } else {
                        PlanGrant::revoke($user->id, 'team');
                    }
                    break;

                case 'customer.subscription.deleted':
                    PlanGrant::revoke($user->id, 'team');
                    break;

                case 'invoice.refunded':
                case 'payment_intent.refunded':
                    // A refund takes the plan back off.
                    PlanGrant::revoke($user->id, 'pilot');
                    PlanGrant::revoke($user->id, 'team');
                    break;
            }
        });
    }
}
