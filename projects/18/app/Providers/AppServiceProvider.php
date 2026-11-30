<?php

namespace App\Providers;

use App\Models\BillingRecord;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Date;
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
     * Cashier handles POST /stripe/webhook itself. This listener is Quiet Den's
     * own per-app handling: it turns the Stripe subscription lifecycle into the
     * billing status the app shows and the room state that follows from it —
     * active (writable), past_due (read-only), cancelled (inactive, invites
     * disabled).
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event): void {
            $type = $event->payload['type'] ?? '';

            if (! in_array($type, [
                'customer.subscription.created',
                'customer.subscription.updated',
                'customer.subscription.deleted',
                'invoice.payment_failed',
            ], true)) {
                return;
            }

            $data = $event->payload['data']['object'] ?? [];

            // An invoice event carries the invoice id in `id` and the subscription
            // id in `parent`; subscription events carry the subscription in `id`.
            $stripeSubscriptionId = $type === 'invoice.payment_failed'
                ? ($data['parent'] ?? $data['subscription_id'] ?? null)
                : ($data['id'] ?? $data['subscription_id'] ?? null);
            $stripeCustomerId = $data['customer'] ?? null;
            $stripeStatus = $data['status'] ?? '';

            if (! $stripeCustomerId) {
                return;
            }

            $user = User::where('stripe_id', $stripeCustomerId)->first();

            if (! $user) {
                return;
            }

            $status = match ($type) {
                'customer.subscription.deleted' => 'cancelled',
                'invoice.payment_failed' => 'past_due',
                default => match ($stripeStatus) {
                    'active', 'trialing' => 'active',
                    'canceled', 'incomplete_expired' => 'cancelled',
                    default => 'past_due',
                },
            };

            $nextDueAt = isset($data['current_period_end'])
                ? Date::createFromTimestamp((int) $data['current_period_end'])
                : null;

            foreach ($user->hostedRooms()->get() as $room) {
                foreach ($room->billing()->get() as $record) {
                    if ($record->status === 'cancelled') {
                        continue;
                    }

                    // Match this subscription, or a record still waiting for its id.
                    if ($record->stripe_subscription_id !== null
                        && $record->stripe_subscription_id !== $stripeSubscriptionId) {
                        continue;
                    }

                    $record->update([
                        'stripe_subscription_id' => $stripeSubscriptionId ?? $record->stripe_subscription_id,
                        'status' => $status,
                        'next_due_at' => $nextDueAt ?? $record->next_due_at,
                    ]);
                }

                $room->update([
                    'status' => match ($status) {
                        'active' => 'active',
                        'past_due' => 'past_due',
                        default => 'inactive',
                    },
                ]);

                // A cancelled subscription also disables the room's invite codes.
                if ($status === 'cancelled') {
                    Invite::where('room_id', $room->id)->update(['expires_at' => now()]);
                }
            }
        });
    }
}
