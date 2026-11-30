<?php

namespace Tests\Support;

use App\Models\Artifact;
use App\Models\Order;
use App\Models\User;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;

/**
 * StripeBilling with the network calls removed, so the tests exercise the real
 * order, membership and webhook logic without a Stripe account. Bound in the
 * test suite only; the app still uses the real StripeBilling.
 */
class FakeStripeBilling extends StripeBilling
{
    public function isConfigured(): bool
    {
        return true;
    }

    public function checkout(?string $price = null): RedirectResponse
    {
        return redirect('https://checkout.stripe.test/session/fake-'.($price ?? 'one-off'));
    }

    /**
     * The order row is still created by ArtifactController::buy; only the
     * Stripe Checkout call is replaced by a canned redirect.
     */
    public function startArtifactPurchase(User $user, Artifact $artifact, Order $order): RedirectResponse
    {
        // The real method stamps the order with the payment intent Stripe
        // creates for the Checkout session; the fake stamps a test id so the
        // webhook tests can find the same order.
        $order->update(['stripe_payment_intent_id' => 'pi_test_artifact_'.$artifact->id]);

        return redirect('https://checkout.stripe.test/session/fake-artifact-'.$artifact->id);
    }

    public function startMembership(User $user): RedirectResponse
    {
        return redirect('https://checkout.stripe.test/session/fake-'.(string) $this->proCollectorPriceId());
    }

    public function portal(\App\Models\User $user): RedirectResponse
    {
        return redirect('https://billing.stripe.test/portal/fake');
    }

    public function cancelMembership(\App\Models\User $user): void
    {
        // The real call talks to Stripe; the status change is asserted through
        // the subscription webhook test.
    }
}
