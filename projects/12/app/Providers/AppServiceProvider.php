<?php

namespace App\Providers;

use App\Models\AuditEvent;
use App\Models\Team;
use App\Models\User;
use App\Services\StripeBilling;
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
     * Cashier handles POST /stripe/webhook itself. This listener is SpendGate's
     * own per-app handling: Stripe's subscription lifecycle sets the team's
     * plan and billing status, which is what unlocks or disables the paid
     * features (rule editing, audit export, plan spend limits), and every
     * change lands in the audit trail.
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
            $stripeCustomerId = $data['customer'] ?? null;
            $stripeStatus = $data['status'] ?? '';

            if (! $stripeCustomerId) {
                return;
            }

            $user = User::where('stripe_id', $stripeCustomerId)->first();

            if (! $user) {
                return;
            }

            $billingStatus = match ($stripeStatus) {
                'active', 'trialing' => 'active',
                'canceled', 'incomplete_expired' => 'cancelled',
                default => 'past_due',
            };

            if ($billingStatus === 'active') {
                $plan = StripeBilling::planForPrice($data['items']['data'][0]['price']['id'] ?? null)
                    ?? ($user->team && $user->team->plan !== 'free' ? $user->team->plan : 'starter');
            } else {
                // Cancelled or unpaid: the PRD's downgrade — Free plan, paid
                // features off, existing data retained.
                $plan = 'free';
            }

            $team = $user->team;

            if (! $team) {
                return;
            }

            $team->update(['plan' => $plan, 'billing_status' => $billingStatus]);
            $user->update(['role' => $billingStatus === 'active' ? 'paid' : 'free']);

            AuditEvent::create([
                'team_id' => $team->id,
                'actor' => 'stripe',
                'action' => 'billing '.$type.': plan '.$plan.', billing status '.$billingStatus,
            ]);
        });
    }
}
