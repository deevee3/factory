<?php

namespace App\Providers;

use App\Models\Action;
use App\Models\BillingSubscription;
use App\Models\Profile;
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
     * Cashier handles POST /stripe/webhook itself. This listener rides the
     * WebhookReceived event Cashier dispatches for every payload and mirrors
     * the subscription state into afterthought_billing_subscriptions and the
     * profile plan — the single source of truth for the plan limits.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event) {
            $payload = $event->payload;
            $type = $payload['type'] ?? '';

            if (! str_starts_with($type, 'customer.subscription.')) {
                return;
            }

            $object = $payload['data']['object'] ?? [];
            $customerId = $object['customer'] ?? null;

            if (! $customerId) {
                return;
            }

            $user = User::where('stripe_id', $customerId)->first();

            if (! $user) {
                return;
            }

            $status = $object['status'] ?? 'unknown';
            $plan = in_array($status, ['active', 'trialing'], true) ? 'pro' : 'free';

            BillingSubscription::forUser($user)->update([
                'stripe_customer_id' => $customerId,
                'stripe_subscription_id' => $object['id'] ?? null,
                'plan' => $plan,
                'status' => $status,
                'current_period_end' => isset($object['current_period_end'])
                    ? \Illuminate\Support\Carbon::createFromTimestamp((int) $object['current_period_end'])
                    : null,
            ]);

            Profile::firstOrCreate(['user_id' => $user->id], ['plan' => 'free'])->update([
                'plan' => $plan,
                'import_limit' => $plan === 'pro' ? null : 1,
            ]);

            Action::record($user, 'billing', $status, [
                'plan' => $plan,
                'event' => $type,
            ]);
        });
    }
}
