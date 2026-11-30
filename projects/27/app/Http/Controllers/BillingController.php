<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Task;
use App\Models\TaskEvent;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Billing page: the two HoldKeeper plans, Stripe Checkout, credits, the
 * payment history, and cancel/renew controls. Checkout stays off while the
 * Stripe keys are placeholders, and the page says so instead of failing.
 */
class BillingController extends Controller
{
    public function index(Request $request, StripeBilling $billing): View
    {
        $user = $request->user();

        return view('billing', [
            'user' => $user,
            'plans' => StripeBilling::PLANS,
            'subscription' => $user->subscription('default'),
            'billingConfigured' => $billing->isConfigured(),
            'payments' => $user->payments()->orderBy('created_at', 'desc')->get(),
            'draftTasks' => $user->tasks()->where('status', 'draft')->orderBy('id')->get(),
        ]);
    }

    /**
     * Pay. Pay-per-call is a one-time Stripe charge; the monthly plan starts a
     * Stripe Checkout subscription. Credits land in hold_agent_users and the
     * first ready draft task goes into the queue.
     */
    public function subscribe(Request $request, StripeBilling $billing): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:pay_per_call,monthly'],
            'task_id' => ['nullable', 'integer'],
        ]);

        $plan = $validated['plan'];
        $user = $request->user();

        if (! $billing->isConfigured() || ! $billing->priceId($plan)) {
            return redirect()->route('billing')
                ->with('error', "Billing isn't set up yet. Set STRIPE_KEY, STRIPE_SECRET, and the plan Price IDs in .env, then pay here.");
        }

        if ($plan === 'monthly') {
            $checkout = $billing->startSubscription($user, $plan);

            Payment::record(
                $user,
                'chk_'.Str::random(16),
                'monthly',
                StripeBilling::PLANS['monthly']['cents'],
                'pending',
                0,
            );

            TaskEvent::record(null, $user, 'payment', 'Monthly checkout started. Stripe will confirm the payment and grant 3 credits.');

            return $checkout['redirect'];
        }

        $charge = $billing->chargeOnce($user, $plan);

        if ($charge['status'] !== 'completed') {
            Payment::record(
                $user,
                'failed_'.Str::random(16),
                'pay_per_call',
                StripeBilling::PLANS['pay_per_call']['cents'],
                'failed',
                0,
            );

            TaskEvent::record(null, $user, 'payment',
                'Stripe charge failed: '.$charge['error'].'. No credits granted — retry from the billing page.');

            return redirect()->route('billing')
                ->with('error', 'That payment failed: '.$charge['error'].'. Try the $5 pay-per-call charge again.');
        }

        Payment::record(
            $user,
            $charge['stripe_payment_id'],
            'pay_per_call',
            StripeBilling::PLANS['pay_per_call']['cents'],
            'completed',
            1,
        );

        $user->update([
            'plan_status' => 'pay_per_call',
            'credits' => $user->credits + 1,
        ]);

        TaskEvent::record(null, $user, 'payment', 'Pay-per-call payment completed. 1 credit granted.');

        if (! empty($validated['task_id'])) {
            $task = Task::find($validated['task_id']);

            if ($task && $task->isOwnedBy($user)) {
                $task->submit($user);
            }
        }

        return redirect()->route('billing')
            ->with('status', 'Payment complete. One call credit is ready to use.');
    }

    public function cancel(Request $request, StripeBilling $billing): RedirectResponse
    {
        $user = $request->user();

        $billing->cancel($user);
        $user->update(['plan_status' => 'cancelled']);

        TaskEvent::record(null, $user, 'payment', 'Subscription cancelled. No further credits will be granted.');

        return redirect()->route('billing')
            ->with('status', 'Subscription cancelled. Completed outcomes and receipts stay available.');
    }

    public function portal(Request $request, StripeBilling $billing): RedirectResponse
    {
        if (! $billing->isConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'The Stripe billing portal needs real Stripe keys in .env.');
        }

        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Payment complete. Stripe will confirm the subscription and grant the credits.');
    }

    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }
}
