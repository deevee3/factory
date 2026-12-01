<?php

namespace App\Providers;

use App\Models\PlanState;
use App\Models\User;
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
     * Cashier handles POST /stripe/webhook itself. This listener is the app's
     * own handling of the subscription lifecycle (created / updated / deleted,
     * including past_due): it mirrors Stripe into app32_plan_states, which is
     * what the app checks before unlocking Pilot features.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event): void {
            $type = $event->payload['type'] ?? '';

            if (! in_array($type, [
                'customer.subscription.created',
                'customer.subscription.updated',
                'customer.subscription.deleted',
            ], true)) {
                return;
            }

            $data = $event->payload['data']['object'] ?? [];
            $stripeSubscriptionId = $data['id'] ?? null;
            $stripeCustomerId = $data['customer'] ?? null;
            $stripeStatus = $data['status'] ?? '';

            if (! $stripeSubscriptionId || ! $stripeCustomerId) {
                return;
            }

            $user = User::where('stripe_id', $stripeCustomerId)->first();

            if (! $user) {
                return;
            }

            $status = match ($stripeStatus) {
                'active', 'trialing' => 'active',
                'canceled', 'incomplete_expired' => 'cancelled',
                default => 'failed', // 'past_due', 'incomplete', ...
            };

            $planState = PlanState::firstOrCreate(['user_id' => $user->id]);

            $planState->update([
                'plan' => $status === 'active' ? 'Pilot' : 'Free',
                'status' => $status,
                'stripe_subscription_id' => $stripeSubscriptionId,
            ]);

            $user->update(['role' => $status === 'active' ? 'paid' : 'free']);
        });
    }
}
