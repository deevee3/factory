<?php

namespace App\Http\Controllers;

use App\Models\Deliverable;
use App\Models\Payment;
use App\Services\RuleMatcher;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class DeliverableController extends Controller
{
    public function __construct(
        protected RuleMatcher $rules,
        protected StripeBilling $billing,
    ) {
    }

    /**
     * Deliverable intake form.
     */
    public function create(): View
    {
        return view('deliverables/create', [
            'riskLevels' => ['AI draft only', 'human review', 'human accountable'],
        ]);
    }

    /**
     * Save the deliverable. The PRD's rule tables classify the deliverable
     * type from the task and draft text, and the risk level picks the liability
     * rule that will be shown on the detail page.
     */
    public function store(Request $request): RedirectResponse
    {
        // Errors are sent back to the intake form itself, so the user sees them
        // where they typed instead of on an unrelated page.
        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:255'],
            'task_text' => ['required', 'string', 'max:2000'],
            'deadline' => ['nullable', 'date'],
            'risk_level' => ['required', 'string', 'in:AI draft only,human review,human accountable'],
            'draft_text' => ['nullable', 'string', 'max:10000'],
            'contact_email' => ['nullable', 'email', 'max:255'],
        ]);

        if ($validator->fails()) {
            return redirect()->route('deliverables.create')
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();

        $deliverable = Deliverable::create([
            'user_id' => Auth::id(),
            'title' => $validated['title'],
            'deliverable_type' => $this->rules->deliverableType($validated['task_text'], $validated['draft_text'] ?? ''),
            'task_text' => $validated['task_text'],
            'deadline' => $validated['deadline'] ?? null,
            'risk_level' => $validated['risk_level'],
            'draft_text' => $validated['draft_text'] ?? null,
            'contact_email' => $validated['contact_email'] ?? Auth::user()->email,
            'status' => 'draft',
            'paid_status' => 'unpaid',
        ]);

        $deliverable->recordEvent('created', Auth::id(), 'Deliverable submitted as '.$deliverable->deliverable_type);

        return redirect()->route('deliverables.show', $deliverable)
            ->with('status', 'Deliverable saved. Classified as '.$deliverable->deliverable_type.'. Pay to unlock a named human review.');
    }

    /**
     * Deliverable detail: the work, the human on the hook, the status, the
     * liability statement, and the payment state.
     */
    public function show(Deliverable $deliverable)
    {
        $user = Auth::user();

        if (! $deliverable->canBeViewedBy($user)) {
            return response()->view('errors.forbidden', ['message' => 'That deliverable belongs to someone else.'], 403);
        }

        return view('deliverables/show', [
            'deliverable' => $deliverable,
            'signOff' => $deliverable->signOff(),
            'liabilityStatement' => $this->rules->liabilityStatement($deliverable->risk_level),
            'humanPanel' => $this->rules->humanPanel(
                $deliverable->risk_level,
                $deliverable->reviewer?->name,
                $deliverable->reviewer?->role,
            ),
            'incidentBehavior' => $this->rules->incidentBehavior($deliverable->risk_level),
            'plans' => config('theme.plans'),
        ]);
    }

    /**
     * Pay for a review of this deliverable through this app's Stripe products.
     * Until real keys and Price IDs are in env, checkout stays off and the
     * user is told what is missing instead of being charged nothing.
     */
    public function pay(Request $request, Deliverable $deliverable): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:standard,premium'],
        ]);

        $user = Auth::user();

        if ($deliverable->user_id !== $user->id) {
            return redirect()->route('deliverables.show', $deliverable)
                ->with('error', 'Only the owner of a deliverable can pay for its review.');
        }

        if (! $this->billing->isConfigured() || ! $this->billing->priceId($validated['plan'])) {
            return redirect()->route('deliverables.show', $deliverable)
                ->with('error', 'Stripe is not configured for this app yet. Set STRIPE_SECRET, STRIPE_KEY and STRIPE_PRICE_'.strtoupper($validated['plan']).' in .env to pay for a review.');
        }

        $payment = Payment::create([
            'deliverable_id' => $deliverable->id,
            'amount' => $this->billing->amount($validated['plan']),
            'plan' => $validated['plan'],
            'status' => 'pending',
        ]);

        $deliverable->update(['paid_status' => 'pending']);
        $deliverable->recordEvent('payment_started', Auth::id(), $this->billing->label($validated['plan']).', '.$this->billing->amount($validated['plan']) / 100);

        return $this->billing->checkout(
            $user,
            $validated['plan'],
            route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}&deliverable='.$deliverable->id,
            route('deliverables.show', $deliverable),
        );
    }
}
