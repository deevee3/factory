<?php

namespace App\Http\Controllers;

use App\Models\BillingEvent;
use App\Models\Org;
use App\Models\PilotLimit;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Billing (PRD page "Billing"). There is no recurring subscription: the Pilot
 * Org is a $0 Stripe product and the Org License is a $1,000 one-time Stripe
 * payment per org. The page shows plan, payment status, last payment date, and
 * a retry link, and stays honest when the Stripe keys are still placeholders.
 */
class BillingController extends Controller
{
    public function index(Request $request, StripeBilling $billing): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->isStaff()) {
            return redirect()->route('dashboard')->with('error', 'Clients do not manage org billing.');
        }

        $org = $user->org;

        if (! $org) {
            return redirect()->route('login')->with('error', 'Your account is not attached to an organization yet.');
        }

        return view('billing', [
            'org' => $org,
            'billingConfigured' => $billing->isConfigured(),
            'licenseAmount' => StripeBilling::LICENSE_AMOUNT,
            'events' => $org->billingEvents()->get(),
            'maxClients' => $org->maxClients(),
            'clientCount' => $org->clients()->count(),
        ]);
    }

    /**
     * Org License checkout (also the retry link after a failed payment).
     */
    public function license(Request $request, StripeBilling $billing): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isAdmin()) {
            return redirect()->route('billing')->with('error', 'Only an org admin can buy the Org License.');
        }

        $org = $user->org;

        if (! $billing->isConfigured() || ! $billing->priceId('license')) {
            return redirect()->route('billing')->with(
                'error',
                'Stripe is not configured for this app yet. Set STRIPE_KEY, STRIPE_SECRET, and STRIPE_PRICE_ORG_LICENSE in .env, then retry the Org License checkout.'
            );
        }

        $checkout = $billing->startCheckout($user, $org, 'license');

        $org->update(['stripe_customer_id' => $checkout['stripe_customer_id'] ?? $org->stripe_customer_id]);

        BillingEvent::create([
            'org_id' => $org->id,
            'stripe_event_id' => $checkout['session_id'],
            'event_type' => 'checkout_started',
            'amount' => StripeBilling::LICENSE_AMOUNT,
            'status' => 'pending',
        ]);

        return $checkout['redirect'];
    }

    /**
     * Enroll the org in the Pilot Org plan (the $0 Stripe product, up to 20
     * clients). Without Stripe keys the pilot limit is still set locally, so
     * the app works and the page says Stripe is not configured yet.
     */
    public function pilot(Request $request, StripeBilling $billing): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isAdmin()) {
            return redirect()->route('billing')->with('error', 'Only an org admin can change the org plan.');
        }

        $org = $user->org;

        if ($org->isPaid()) {
            return redirect()->route('billing')->with('error', 'This org already holds a paid Org License.');
        }

        $limit = $org->pilotLimit;

        if (! $limit) {
            PilotLimit::create([
                'org_id' => $org->id,
                'max_clients' => 20,
                'paid_status' => 'pilot',
                'expires_at' => now()->addDays(30),
            ]);
        }

        if (! $billing->isConfigured() || ! $billing->priceId('pilot')) {
            return redirect()->route('billing')->with(
                'status',
                'Pilot Org limits are set (20 clients). Stripe is not configured for this app yet, so the $0 Pilot Org product was not created in Stripe.'
            );
        }

        $checkout = $billing->startCheckout($user, $org, 'pilot');

        $org->update(['stripe_customer_id' => $checkout['stripe_customer_id'] ?? $org->stripe_customer_id]);

        BillingEvent::create([
            'org_id' => $org->id,
            'stripe_event_id' => $checkout['session_id'],
            'event_type' => 'checkout_started',
            'amount' => 0,
            'status' => 'pending',
        ]);

        return $checkout['redirect'];
    }

    public function checkoutSuccess(Request $request): RedirectResponse
    {
        $user = $request->user();
        $org = $user->org;

        if ($org) {
            BillingEvent::create([
                'org_id' => $org->id,
                'stripe_event_id' => (string) $request->query('session_id', 'checkout'),
                'event_type' => 'license_checkout_success',
                'amount' => StripeBilling::LICENSE_AMOUNT,
                'status' => 'succeeded',
            ]);

            $org->update(['license_status' => 'paid']);
        }

        return redirect()->route('billing')
            ->with('status', 'Payment complete. The Org License is active and paid features are unlocked.');
    }

    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made, and Pilot Org limits still apply.');
    }
}
