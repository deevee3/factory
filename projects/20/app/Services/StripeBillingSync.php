<?php

namespace App\Services;

use App\Models\LearningBillingEvent;
use App\Models\LearningSubscription;
use App\Models\LearningUser;
use Illuminate\Support\Facades\Log;

/**
 * Keeps SprintLoop's own billing state (learning_subscriptions) in sync with
 * Stripe and records every webhook in learning_billing_events. Cashier still
 * handles its own subscriptions table at POST /stripe/webhook; this runs on
 * the WebhookReceived event Cashier dispatches for every payload.
 */
class StripeBillingSync
{
    public static function handle(array $payload): void
    {
        $type = (string) ($payload['type'] ?? '');
        $data = $payload['data']['object'] ?? [];
        $eventId = $payload['id'] ?? null;

        // "If Stripe webhook fails, app retries and logs event."
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                self::apply($type, $data, $eventId);

                return;
            } catch (\Throwable $e) {
                Log::error(
                    'SprintLoop Stripe webhook ['.$type.'] failed on attempt '.$attempt.': '.$e->getMessage()
                );

                if ($attempt === 2) {
                    try {
                        LearningBillingEvent::create([
                            'subscription_id' => null,
                            'event_type' => $type,
                            'stripe_event_id' => $eventId,
                            'status' => 'failed',
                        ]);
                    } catch (\Throwable $inner) {
                        Log::error('SprintLoop could not log the failed webhook: '.$inner->getMessage());
                    }
                }
            }
        }
    }

    private static function apply(string $type, array $data, ?string $eventId): void
    {
        $customerId = $data['customer'] ?? null;
        $user = $customerId ? LearningUser::where('stripe_id', $customerId)->first() : null;

        if ($user === null) {
            LearningBillingEvent::create([
                'subscription_id' => null,
                'event_type' => $type,
                'stripe_event_id' => $eventId,
                'status' => 'ignored',
            ]);

            return;
        }

        $plan = self::planFor($type, $data);
        $status = self::statusFor($type, $data);

        $record = LearningSubscription::updateOrCreate(
            ['user_id' => $user->id, 'plan' => $plan],
            [
                'stripe_customer_id' => $customerId,
                'stripe_subscription_id' => $type === 'checkout.session.completed' ? null : ($data['id'] ?? null),
                'status' => $status,
                'current_period_end' => $data['current_period_end'] ?? null,
            ],
        );

        $user->plan = $status === 'active' ? $plan : 'free';
        $user->subscription_status = $status;
        $user->save();

        LearningBillingEvent::create([
            'subscription_id' => $record->id,
            'event_type' => $type,
            'stripe_event_id' => $eventId,
            'status' => $status,
        ]);
    }

    private static function planFor(string $type, array $data): string
    {
        if ($type === 'checkout.session.completed') {
            return ($data['mode'] ?? '') === 'subscription' ? 'membership' : 'sprint_pass';
        }

        $priceId = $data['items']['data'][0]['price']['id'] ?? null;

        foreach (config('factory.plans') as $key => $plan) {
            if ($priceId !== null && $plan['price_id'] === $priceId) {
                return $key;
            }
        }

        return 'membership';
    }

    private static function statusFor(string $type, array $data): string
    {
        if ($type === 'invoice.payment_failed') {
            return 'past_due';
        }

        if ($type === 'customer.subscription.deleted') {
            return 'cancelled';
        }

        if ($type === 'checkout.session.completed') {
            return 'active';
        }

        return match (strtolower((string) ($data['status'] ?? ''))) {
            'active', 'trialing' => 'active',
            'past_due' => 'past_due',
            'canceled', 'cancelled' => 'cancelled',
            default => 'inactive',
        };
    }
}
