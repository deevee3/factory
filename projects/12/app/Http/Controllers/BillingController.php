<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\User;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use App\Models\Team;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(Request $request): View
    {
        $team = Team::forUser($request->user());
        $billing = new StripeBilling();

        return view('billing', [
            'team' => $team,
            'user' => $request->user(),
            'subscription' => $billing->isConfigured() ? $request->user()->subscription('default') : null,
            'billingConfigured' => $billing->isConfigured(),
            'invoices' => $billing->isConfigured() ? $request->user()->invoices() : [],
            'plans' => StripeBilling::PLANS,
        ]);
    }

    /**
     * Upgrade plan through Stripe Checkout. The team moves to 'pending' until
     * Stripe's webhook confirms the subscription; the webhook sets plan and
     * billing_status and unlocks the paid features.
     */
    public function subscribe(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:starter,growth,enterprise'],
        ]);

        $billing = new StripeBilling();
        $team = Team::forUser($request->user());

        if (! $billing->isConfigured() || ! $billing->priceId($validated['plan'])) {
            return redirect()->route('billing')->with(
                'error',
                "Billing isn't set up yet: set STRIPE_SECRET, STRIPE_KEY, and the plan Price ID (STRIPE_PRICE_".strtoupper($validated['plan']).') in .env before subscribing.'
            );
        }

        $team->update(['plan' => $validated['plan'], 'billing_status' => 'pending']);

        AuditEvent::create([
            'team_id' => $team->id,
            'actor' => $request->user()->display_name,
            'action' => 'subscription_started: plan '.$validated['plan'],
        ]);

        $result = $billing->startSubscription($request->user(), $validated['plan']);

        return $result['redirect'];
    }

    public function portal(Request $request): RedirectResponse
    {
        $billing = new StripeBilling();

        if (! $billing->isConfigured()) {
            return redirect()->route('billing')->with('error', "Billing isn't set up yet, so there is no Stripe portal to open.");
        }

        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    /**
     * Cancel: Stripe cancels the subscription, the team drops to Free, and the
     * paid features (rule editing, audit export) go off. Existing data stays.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $billing = new StripeBilling();
        $team = Team::forUser($request->user());

        $subscription = $billing->isConfigured() ? $request->user()->subscription('default') : null;

        if (! $subscription) {
            $team->update(['plan' => 'free', 'billing_status' => 'none']);

            return redirect()->route('billing')
                ->with('error', 'There is no Stripe subscription to cancel yet. The team stays on the Free plan.');
        }

        $billing->cancel($request->user());

        $team->update(['plan' => 'free', 'billing_status' => 'cancelled']);
        $request->user()->update(['role' => 'free']);

        AuditEvent::create([
            'team_id' => $team->id,
            'actor' => $request->user()->display_name,
            'action' => 'subscription_cancelled: downgraded to Free',
        ]);

        return redirect()->route('billing')
            ->with('status', 'Subscription cancelled. The team is back on the Free plan; spend data is retained.');
    }

    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Payment complete. Your subscription is active once Stripe confirms it.');
    }

    /**
     * Stripe's subscription webhook. When STRIPE_WEBHOOK_SECRET is set the
     * signature is verified; without it (local development, tests) the payload
     * is taken as-is. The lifecycle sets the team's plan, billing status, and
     * the user's role, and writes an audit event.
     */
    public function webhook(Request $request): JsonResponse
    {
        $payload = $request->input();
        $type = (string) ($payload['type'] ?? '');

        if (! in_array($type, [
            'customer.subscription.created',
            'customer.subscription.updated',
            'customer.subscription.deleted',
        ], true)) {
            return new JsonResponse(['handled' => false]);
        }

        $secret = (string) config('services.stripe.webhook_secret');

        if ($secret !== '' && ! str_contains($secret, 'replace_with_')) {
            try {
                \Stripe\Webhook::verifySignature(
                    $request->getContent(),
                    (string) $request->header('Stripe-Signature', ''),
                    $secret
                );
            } catch (\Stripe\Exception\SignatureVerificationException $e) {
                return new JsonResponse(['error' => 'Invalid Stripe webhook signature.'], 400);
            }
        }

        $data = $payload['data']['object'] ?? [];
        $customerId = $data['customer'] ?? null;
        $subscriptionId = $data['id'] ?? null;
        $status = (string) ($data['status'] ?? '');

        if (! $customerId || ! $subscriptionId) {
            return new JsonResponse(['handled' => false, 'error' => 'Webhook payload is missing the subscription id or customer.']);
        }

        $user = User::where('stripe_id', $customerId)->first();

        if (! $user) {
            return new JsonResponse(['handled' => false, 'error' => 'No SpendGate account matches this Stripe customer.']);
        }

        $team = $user->team;

        if (! $team) {
            return new JsonResponse(['handled' => false, 'error' => 'This account has no team to bill.']);
        }

        if ($type === 'customer.subscription.deleted' || in_array($status, ['canceled', 'incomplete_expired'], true)) {
            $team->update(['plan' => 'free', 'billing_status' => 'cancelled', 'stripe_subscription_id' => $subscriptionId]);
            $user->update(['role' => 'free']);

            AuditEvent::create([
                'team_id' => $team->id,
                'actor' => 'stripe',
                'action' => 'billing.cancelled: plan free',
            ]);

            return new JsonResponse(['handled' => true, 'billing_status' => 'cancelled']);
        }

        $plan = StripeBilling::planForPrice($data['items']['data'][0]['price']['id'] ?? null) ?? $team->plan;
        $billingStatus = in_array($status, ['active', 'trialing'], true) ? 'active' : 'past_due';

        $team->update([
            'plan' => $plan,
            'billing_status' => $billingStatus,
            'stripe_subscription_id' => $subscriptionId,
        ]);
        $user->update(['role' => $billingStatus === 'active' ? 'paid' : 'free']);

        AuditEvent::create([
            'team_id' => $team->id,
            'actor' => 'stripe',
            'action' => 'billing.upgraded: plan '.$plan.' ('.$billingStatus.')',
        ]);

        return new JsonResponse(['handled' => true, 'billing_status' => $billingStatus, 'plan' => $plan]);
    }

    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }
}
