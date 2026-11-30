<?php

namespace App\Http\Controllers;

use App\Models\ExitPlan;
use App\Models\Order;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ExitPlanController extends Controller
{
    /**
     * The user's most recent exit plan.
     */
    public function index(Request $request): RedirectResponse|View
    {
        $plan = ExitPlan::latestForUser($request->user());

        if (! $plan) {
            return redirect()->route('audit')
                ->with('error', 'No exit plan yet. Run an audit and export it to create one.');
        }

        return view('exit-plan', ['plan' => $plan]);
    }

    public function show(Request $request, ExitPlan $plan): View
    {
        $this->ownedPlan($request, $plan);

        return view('exit-plan', ['plan' => $plan]);
    }

    /**
     * Export renders the copyable summary stored on the plan — unlocked plans
     * only.
     */
    public function export(Request $request, ExitPlan $plan): RedirectResponse|Response
    {
        $this->ownedPlan($request, $plan);

        if (! $plan->isUnlocked()) {
            return redirect()->route('exit-plan.show', $plan)
                ->with('error', 'The full plan exports after you unlock it for $99.');
        }

        return response($plan->summary)
            ->header('Content-Type', 'text/plain')
            ->header('Content-Disposition', 'attachment; filename="exit-plan.txt"');
    }

    /**
     * Unlock starts Stripe Checkout for the $99 exit plan. Stripe's webhook
     * flips the plan to 'unlocked' once the order is paid.
     */
    public function unlock(Request $request, ExitPlan $plan, StripeBilling $billing): RedirectResponse
    {
        $this->ownedPlan($request, $plan);

        if ($plan->isUnlocked()) {
            return redirect()->route('exit-plan.show', $plan)
                ->with('status', 'This exit plan is already unlocked.');
        }

        if (! $billing->isConfigured() || ! $billing->priceId('exit_plan')) {
            return redirect()->route('exit-plan.show', $plan)
                ->with('error', 'Stripe is not set up for this app yet. Set STRIPE_KEY, STRIPE_SECRET, and STRIPE_PRICE_EXIT_PLAN in .env, then unlock.');
        }

        $order = Order::create([
            'user_id' => $request->user()->id,
            'plan' => 'exit_plan',
            'amount' => StripeBilling::PLANS['exit_plan']['amount'],
            'status' => 'pending',
        ]);

        $checkout = $billing->startCheckout($request->user(), $order);

        $order->update(['stripe_order_id' => $checkout['stripe_order_id']]);

        return $checkout['redirect'];
    }

    protected function ownedPlan(Request $request, ExitPlan $plan): void
    {
        if ($plan->user_id !== $request->user()->id) {
            abort(404, 'That exit plan is not yours.');
        }
    }
}
