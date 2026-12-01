<?php

namespace App\Http\Controllers;

use App\Models\PlanAccess;
use App\Models\StripeEvent;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stripe\Webhook;

/**
 * The app's own Stripe webhook (PRD: POST /webhooks/stripe/second-act).
 * Every payload is recorded in second_act_stripe_events and the matching
 * second_act_plan_access row is updated: subscribe unlocks, cancel closes the
 * monthly plan, a failed payment starts the 7-day grace period, and a refund
 * makes the plan inactive.
 */
class StripeWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $secret = (string) config('services.stripe.webhook_secret');

        if ($secret === '' || str_contains($secret, 'your_')) {
            return response()->json([
                'error' => 'STRIPE_WEBHOOK_SECRET is not set, so this payload cannot be verified. Set it in .env.',
            ], 400);
        }

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                $request->header('Stripe-Signature', ''),
                $secret
            );
        } catch (\Exception $e) {
            return response()->json(['error' => 'Stripe webhook signature rejected: '.$e->getMessage()], 400);
        }

        StripeEvent::updateOrCreate(
            ['event_id' => $event->id],
            ['type' => $event->type, 'payload' => json_decode($event->toJSON(), true), 'processed_at' => now()]
        );

        $userId = $this->resolveUserId($event);

        if (! $userId) {
            return response()->json(['ok' => true, 'note' => 'No matching user for this Stripe event; the event was recorded.']);
        }

        $object = $event->data->object;

        switch ($event->type) {
            case 'checkout.session.completed':
                if ($object->mode === 'payment') {
                    PlanAccess::grant($userId, 'full_plan',
                        config('services.stripe.product_full_plan'),
                        config('services.stripe.price_full_plan'));
                } else {
                    PlanAccess::grant($userId, 'monthly',
                        config('services.stripe.product_monthly_checkin'),
                        config('services.stripe.price_monthly_checkin'),
                        is_string($object->subscription ?? null) ? $object->subscription : null);
                }
                break;

            case 'customer.subscription.created':
            case 'customer.subscription.updated':
                $status = $object->status ?? '';

                if (in_array($status, ['active', 'trialing'], true)) {
                    PlanAccess::grant($userId, 'monthly',
                        config('services.stripe.product_monthly_checkin'),
                        config('services.stripe.price_monthly_checkin'),
                        $object->id ?? null);
                } elseif ($status === 'past_due') {
                    PlanAccess::markPastDue($userId, config('second_act.grace_days'));
                } elseif (in_array($status, ['canceled', 'incomplete'], true)) {
                    PlanAccess::markCanceled($userId, $object->ended_at ?? null);
                }
                break;

            case 'invoice.payment_failed':
                PlanAccess::markPastDue($userId, config('second_act.grace_days'));
                break;

            case 'refund.created':
                PlanAccess::markInactive($userId, $object->metadata['plan'] ?? 'full_plan');
                break;
        }

        return response()->json(['ok' => true, 'handled' => $event->type]);
    }

    private function resolveUserId(\Stripe\Event $event): ?int
    {
        $object = $event->data->object;

        if (isset($object->metadata['user_id'])) {
            return (int) $object->metadata['user_id'];
        }

        $customer = $object->customer ?? null;

        if (is_string($customer)) {
            $user = User::where('stripe_id', $customer)->first();

            return $user?->id;
        }

        return null;
    }
}
