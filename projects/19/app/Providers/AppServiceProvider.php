<?php

namespace App\Providers;

use App\Models\Deliverable;
use App\Models\Payment;
use App\Models\Reviewer;
use App\Models\ReviewerAvailability;
use App\Models\ReviewerAssignment;
use App\Models\User;
use App\Models\WebhookEvent;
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
     * Cashier handles POST /stripe/webhook itself. This listener is Hookline
     * Review's own per-app handling: every payload is recorded in
     * hookline_webhook_events (audit + idempotency), and the subscription
     * lifecycle decides whether a deliverable is paid, failed, or cancelled —
     * which in turn decides whether a named human can sign it off.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event): void {
            $payload = $event->payload;
            $type = $payload['type'] ?? '';

            $record = WebhookEvent::create([
                'stripe_event_id' => $payload['id'] ?? null,
                'event_type' => $type,
                'payload' => $payload,
                'received_at' => now(),
            ]);

            if (! in_array($type, [
                'customer.subscription.created',
                'customer.subscription.updated',
                'customer.subscription.deleted',
                'invoice.payment_failed',
            ], true)) {
                return;
            }

            $data = $payload['data']['object'] ?? [];
            $stripeSubscriptionId = $data['id'] ?? $data['subscription'] ?? null;
            $stripeCustomerId = $data['customer'] ?? null;
            $stripeStatus = $data['status'] ?? '';

            if (! $stripeCustomerId) {
                return;
            }

            $user = User::where('stripe_id', $stripeCustomerId)->first();

            if (! $user) {
                return;
            }

            $status = match ($stripeStatus) {
                'active', 'trialing' => 'paid',
                'canceled', 'incomplete_expired' => 'cancelled',
                default => 'failed',
            };

            if ($type === 'invoice.payment_failed') {
                $status = 'failed';
            }

            if ($type === 'customer.subscription.deleted') {
                $status = 'cancelled';
            }

            $deliverables = Deliverable::where('user_id', $user->id)->get();

            foreach ($deliverables as $deliverable) {
                $payments = Payment::where('deliverable_id', $deliverable->id)->get();

                if ($payments->isEmpty()) {
                    continue;
                }

                foreach ($payments as $payment) {
                    if ($stripeSubscriptionId && $payment->stripe_subscription_id === null) {
                        $payment->update(['stripe_subscription_id' => $stripeSubscriptionId]);
                    }

                    $payment->update(['status' => $status]);
                }

                $deliverable->update(['paid_status' => $status]);

                if ($status === 'paid') {
                    $this->assignReviewer($deliverable);
                    $deliverable->recordEvent('payment_received', $user->id, $payments->first()->plan.' payment confirmed by Stripe');
                    $user->ensureProfile()->update(['role' => 'paying']);
                } elseif ($status === 'cancelled' && ! $deliverable->isSignedOff()) {
                    // Future entitlements end; completed reviews stay as they are.
                    $deliverable->update(['status' => 'draft', 'assigned_reviewer_id' => null]);
                    $deliverable->recordEvent('entitlement_end', $user->id, 'Subscription cancelled before sign-off');
                } elseif ($status === 'failed') {
                    $deliverable->recordEvent('payment_failed', $user->id, 'Stripe reported a failed payment');
                }
            }

            if ($status !== 'paid') {
                $profile = $user->profile;

                if ($profile && $profile->role === 'paying') {
                    $profile->update(['role' => 'free']);
                }
            }

            $record->update(['processed_at' => now()]);
        });
    }

    /**
     * A paid deliverable gets a named human: the active reviewer with the most
     * spare capacity. If nobody is available the deliverable stays waiting for
     * a reviewer, and the audit trail says so.
     */
    protected function assignReviewer(Deliverable $deliverable): void
    {
        if ($deliverable->assigned_reviewer_id) {
            return;
        }

        $reviewers = Reviewer::where('active', true)->get();

        $best = null;
        $bestLoad = PHP_INT_MAX;

        foreach ($reviewers as $reviewer) {
            $capacity = ReviewerAssignment::where('reviewer_id', $reviewer->id)
                ->where('status', '!=', 'signed_off')
                ->count();

            $max = ReviewerAvailability::where('reviewer_id', $reviewer->id)->value('max_deliverables') ?? 3;

            if ($capacity >= $max) {
                continue;
            }

            if ($capacity < $bestLoad) {
                $bestLoad = $capacity;
                $best = $reviewer;
            }
        }

        if (! $best) {
            $deliverable->recordEvent('no_reviewer_available', null, 'Paid deliverable waiting for an active reviewer');

            return;
        }

        $deliverable->update([
            'assigned_reviewer_id' => $best->id,
            'status' => $deliverable->status === 'draft' ? 'awaiting_review' : $deliverable->status,
        ]);

        ReviewerAssignment::create([
            'deliverable_id' => $deliverable->id,
            'reviewer_id' => $best->id,
            'status' => 'pending',
            'assigned_at' => now(),
        ]);

        $deliverable->recordEvent('reviewer_assigned', null, $best->name.' is on the hook for this review');
    }
}
