<?php

namespace App\Http\Controllers;

use App\Models\AdminAction;
use App\Models\License;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Stripe\StripeClient;

class AdminLicenseController extends Controller
{
    /**
     * Admin licenses: every issued license with its key, status, buyer,
     * product, and event trail.
     */
    public function index(): View
    {
        return view('admin/licenses', [
            'licenses' => License::with('user', 'product', 'events', 'downloads')->latest('issued_at')->get(),
        ]);
    }

    public function revoke(Request $request, License $license): RedirectResponse
    {
        $license->revoke($request->user()->id);

        AdminAction::record($request->user(), 'license_revoked', $license->id, $license->license_key);

        return redirect()->route('admin.licenses.index')
            ->with('status', 'Revoked license '.$license->license_key.'. Its download link no longer works.');
    }

    /**
     * Refund a one-time purchase from the admin side: Stripe issues the
     * refund, the order is marked refunded, and the license is revoked.
     */
    public function refund(Request $request, License $license): RedirectResponse
    {
        $order = \App\Models\Order::where('user_id', $license->user_id)
            ->where('product_id', $license->product_id)
            ->where('status', 'paid')
            ->latest('id')
            ->first();

        $secret = (string) config('services.stripe.secret');

        if (! $order || ! $order->stripe_payment_intent_id) {
            return redirect()->route('admin.licenses.index')
                ->with('error', 'No Stripe order is attached to that license, so it cannot be refunded.');
        }

        if ($secret === '' || str_contains($secret, 'your_')) {
            return redirect()->route('admin.licenses.index')
                ->with('error', 'Stripe is not configured, so the refund could not be issued. Set STRIPE_SECRET in .env.');
        }

        try {
            (new StripeClient($secret))->refunds->create([
                'payment_intent' => $order->stripe_payment_intent_id,
            ]);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            return redirect()->route('admin.licenses.index')
                ->with('error', 'Stripe could not issue the refund: '.$e->getMessage());
        }

        $order->status = 'refunded';
        $order->save();

        $license->revoke($request->user()->id);

        AdminAction::record($request->user(), 'license_refunded', $license->id, $license->license_key);

        return redirect()->route('admin.licenses.index')
            ->with('status', 'Refunded and revoked license '.$license->license_key.'.');
    }

    /**
     * Reissue: a fresh key and a fresh tokenized download link for a buyer
     * who lost theirs.
     */
    public function reissue(Request $request, License $license): RedirectResponse
    {
        $license->reissue($request->user()->id);

        AdminAction::record($request->user(), 'license_reissued', $license->id, $license->license_key);

        return redirect()->route('admin.licenses.index')
            ->with('status', 'Reissued license '.$license->license_key.' with a new download link.');
    }
}
