<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BillingController extends Controller
{
    /**
     * Plans, order history, and the cancel/refund path for a pending review.
     */
    public function index(StripeBilling $billing): View
    {
        $user = Auth::user();
        $orders = $user->orders()->latest('id')->get();

        return view('billing', [
            'user' => $user,
            'plan' => $user->planName(),
            'plans' => StripeBilling::PRODUCTS,
            'orders' => $orders,
            'configured' => $billing->isConfigured(),
            'failedOrders' => $orders->filter(fn (Order $order): bool => $order->status === Order::STATUS_FAILED),
        ]);
    }

    /**
     * Buy button → Stripe Checkout for one of ToolRank's products.
     */
    public function buy(Request $request, StripeBilling $billing): RedirectResponse
    {
        $validated = $request->validate([
            'product' => ['required', 'string', 'in:template_pack,rate_review'],
        ]);

        $result = $billing->startCheckout($request->user(), $validated['product']);

        if ($result['error']) {
            return redirect()->route('billing')
                ->with('error', $result['error']);
        }

        return $result['redirect'];
    }

    /**
     * Cancel a pending rate review: refund the Stripe charge, cancel the order,
     * and free the slot.
     */
    public function cancelOrder(Request $request, int $order, StripeBilling $billing): RedirectResponse
    {
        $model = Order::findOrFail($order);

        if ($model->user_id !== $request->user()->id) {
            abort(403, 'That order belongs to another account.');
        }

        if ($model->product !== 'rate_review') {
            return redirect()->route('billing')
                ->with('error', 'Only a rate review booking can be cancelled.');
        }

        try {
            $billing->cancelOrder($model);
        } catch (\Throwable $e) {
            return redirect()->route('billing')
                ->with('error', 'The refund could not be issued: '.$e->getMessage());
        }

        return redirect()->route('billing')
            ->with('status', 'Rate review cancelled and refunded.');
    }

    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout complete. Stripe will confirm the payment through its webhook.');
    }

    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }
}
