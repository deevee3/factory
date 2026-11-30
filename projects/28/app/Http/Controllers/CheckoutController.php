<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\PilotSignup;
use App\Models\Rule;
use App\Models\Setting;
use App\Services\PaymentFulfillment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Stripe\StripeClient;

class CheckoutController extends Controller
{
    /**
     * Pilot sign-up page: who is buying, and the $49 pilot offer.
     */
    public function pilot(): View
    {
        $pilot = Product::published()->where('kind', 'pilot')->first();

        return view('pilot', [
            'pilot' => $pilot,
            'pilotCtaLabel' => Rule::value('pilot_cta', config('ownpack.pilot_cta_label')),
        ]);
    }

    /**
     * "Get the starter pack": one-time Stripe Checkout for a starter-pack
     * product.
     */
    public function buy(Request $request, Product $product): RedirectResponse
    {
        if (! $product->is_published) {
            return redirect()->route('catalog.index')
                ->with('error', 'That product is not on sale.');
        }

        return $this->startCheckout($product, $request->user(), null, null);
    }

    /**
     * "Sign pilot": collects the buyer's name and email, then opens Stripe
     * Checkout for the $49 pilot. The pilot signup row is only marked paid
     * when Stripe reports the charge.
     */
    public function pilotSignup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'buyer_name' => ['required', 'string', 'max:255'],
            'buyer_email' => ['required', 'email', 'max:255'],
        ]);

        $pilot = Product::published()->where('kind', 'pilot')->first();

        if (! $pilot) {
            return redirect()->route('catalog.index')
                ->with('error', 'The pilot offer is not published yet.');
        }

        // Record the buyer before Stripe checkout starts: the pilot signup is
        // pending until the webhook reports the charge as paid.
        PilotSignup::record(
            $request->user()->id,
            $validated['buyer_name'],
            $validated['buyer_email'],
            $pilot->price_cents,
            null,
            'pending'
        );

        return $this->startCheckout($pilot, $request->user(), $validated['buyer_name'], $validated['buyer_email']);
    }

    /**
     * Stripe Checkout returns here. The order and license are created only
     * when Stripe reports the session as paid.
     */
    public function success(Request $request): View
    {
        $sessionId = (string) $request->query('session_id', '');
        $user = $request->user();
        $license = null;
        $error = null;

        if ($sessionId && $this->stripeSecret()) {
            try {
                $session = (new StripeClient($this->stripeSecret()))
                    ->checkout->sessions->retrieve($sessionId);

                if ($session->payment_status === 'paid') {
                    $product = Product::find((int) ($session->metadata['product_id'] ?? 0));

                    if ($product) {
                        PaymentFulfillment::settle(
                            $user,
                            $product,
                            $session->payment_intent,
                            $session->order ?? null,
                            (int) ($session->metadata['amount_cents'] ?? $product->price_cents),
                            $session->metadata['buyer_name'] ?? null,
                            $session->metadata['buyer_email'] ?? null,
                        );

                        $license = $user->licenses()->where('product_id', $product->id)->first();
                    }
                } else {
                    $error = 'Stripe reports this checkout as '.$session->payment_status.'; no license was issued yet. You can try again.';
                }
            } catch (\Stripe\Exception\ApiErrorException $e) {
                $error = 'Could not confirm the payment with Stripe: '.$e->getMessage();
            }
        }

        return view('checkout/success', [
            'license' => $license,
            'error' => $error,
        ]);
    }

    public function cancel(): RedirectResponse
    {
        return redirect()->route('catalog.index')
            ->with('error', 'Checkout cancelled. Nothing was charged, and no license was issued — you can try again.');
    }

    /**
     * Build the one-time Stripe Checkout session. If Stripe is not
     * configured for this app, say so plainly instead of failing.
     */
    private function startCheckout(Product $product, $user, ?string $buyerName, ?string $buyerEmail): RedirectResponse
    {
        $secret = $this->stripeSecret();

        if (! $secret) {
            return redirect()->route('product.show', $product->slug)
                ->with('error', 'Billing isn\'t set up for this app yet. Add this app\'s Stripe keys and Price IDs to .env, then try again.');
        }

        $priceId = $product->stripePriceId();

        if (! $priceId || str_contains($priceId, 'your_')) {
            return redirect()->route('product.show', $product->slug)
                ->with('error', 'No Stripe Price ID is set for '.$product->name+'. Add it on the admin settings page or in .env.');
        }

        try {
            $session = (new StripeClient($secret))->checkout->sessions->create([
                'mode' => 'payment',
                'line_items' => [['price' => $priceId, 'quantity' => 1]],
                'metadata' => [
                    'app' => config('factory.slug'),
                    'user_id' => (string) $user->id,
                    'product_id' => (string) $product->id,
                    'kind' => $product->kind,
                    'amount_cents' => (string) $product->price_cents,
                    'buyer_name' => $buyerName ?? $user->name,
                    'buyer_email' => $buyerEmail ?? $user->email,
                ],
                'success_url' => rtrim((string) config('app.url'), '/').'/checkout/success?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => rtrim((string) config('app.url'), '/').'/catalog',
            ]);

            return redirect($session->url);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            return redirect()->route('product.show', $product->slug)
                ->with('error', 'Stripe could not create the checkout session: '.$e->getMessage());
        }
    }

    private function stripeSecret(): ?string
    {
        $secret = (string) config('services.stripe.secret');

        return $secret !== '' && ! str_contains($secret, 'your_') ? $secret : null;
    }
}
