<?php

namespace App\Http\Controllers;

use App\Models\Artifact;
use App\Models\Creator;
use App\Models\Order;
use App\Models\Signal;
use App\Services\HumanProofScore;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Artifact pages: the public detail page, the submit and edit forms, and the
 * buy action. Scoring is computed server-side from the stored rules every time
 * an artifact or its evidence changes.
 */
class ArtifactController extends Controller
{
    /**
     * Public artifact detail: fields, score, badge, creator story. The full
     * provenance packet is for Pro Collector members and the artifact's own
     * creator; everyone else sees the proof summary.
     */
    public function show(Artifact $artifact): View
    {
        $user = Auth::user();
        $isOwner = $user && $artifact->ownerUserId() === $user->id;

        return view('artifacts.show', [
            'artifact' => $artifact,
            'signals' => $artifact->signals,
            'score' => $artifact->score(),
            'canSeePacket' => $isOwner || ($user && $user->isProCollector()),
            'billingConfigured' => (new StripeBilling)->isConfigured(),
        ]);
    }

    public function create(): View
    {
        $user = Auth::user();

        return view('artifacts.form', [
            'artifact' => null,
            'creator' => $user->creators()->first(),
        ]);
    }

    public function store(Request $request, StripeBilling $billing): RedirectResponse
    {
        $data = $this->validateArtifact($request);
        $user = Auth::user();

        $creator = Creator::updateOrCreate(
            ['user_id' => $user->id],
            ['name' => $data['creator_name'], 'situation' => $data['situation']]
        );

        $artifact = Artifact::create([
            'creator_id' => $creator->id,
            'title' => $data['title'],
            'description' => $data['description'],
            'price_cents' => $data['price_cents'],
            'status' => Artifact::STATUS_LISTED,
        ]);

        $this->storeSignals($artifact, $data);

        $user->update(['role' => 'creator']);

        $score = (new HumanProofScore)->computeAndStore($artifact);

        return redirect()
            ->route('artifacts.show', $artifact)
            ->with('status', "Artifact filed. Human-proof score: {$score->score} — {$score->badge}.");
    }

    public function edit(Artifact $artifact): View
    {
        $this->authorizeOwner($artifact);

        return view('artifacts.form', [
            'artifact' => $artifact,
            'creator' => $artifact->creator,
        ]);
    }

    public function update(Request $request, Artifact $artifact): RedirectResponse
    {
        $this->authorizeOwner($artifact);

        $data = $this->validateArtifact($request);

        $artifact->update([
            'title' => $data['title'],
            'description' => $data['description'],
            'price_cents' => $data['price_cents'],
        ]);

        $creator = $artifact->creator;
        $creator->update(['name' => $data['creator_name'], 'situation' => $data['situation']]);

        $this->storeSignals($artifact, $data);

        $score = (new HumanProofScore)->computeAndStore($artifact->fresh());

        return redirect()
            ->route('artifacts.show', $artifact)
            ->with('status', "Artifact updated. Score recomputed: {$score->score} — {$score->badge}.");
    }

    public function destroy(Artifact $artifact): RedirectResponse
    {
        $this->authorizeOwner($artifact);

        // Signals and scores cascade with the artifact; orders keep their row
        // (artifact_id goes to NULL) so the purchase history survives.
        $artifact->delete();

        return redirect()
            ->route('creator.dashboard')
            ->with('status', 'Artifact removed. Its orders stay on the record.');
    }

    /**
     * Buy: create the order, then open Stripe Checkout for the artifact's
     * stored price. The webhook, not this request, decides whether it is paid.
     */
    public function buy(Artifact $artifact, StripeBilling $billing): RedirectResponse
    {
        $user = Auth::user();

        if (! $billing->isConfigured()) {
            return redirect()
                ->route('artifacts.show', $artifact)
                ->with('error', 'Stripe is not configured for Handmark yet. Set STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET in .env, then buy.');
        }

        $order = Order::create([
            'artifact_id' => $artifact->id,
            'buyer_id' => $user->id,
            'amount_cents' => (int) $artifact->price_cents,
            'status' => Order::STATUS_PENDING,
        ]);

        return $billing->startArtifactPurchase($user, $artifact, $order);
    }

    /**
     * @return array{title: string, description: ?string, creator_name: string, situation: ?string, price_cents: int, imperfections: ?string, process_notes: ?string, scarcity: ?string}
     */
    protected function validateArtifact(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'creator_name' => ['required', 'string', 'max:255'],
            'situation' => ['nullable', 'string', 'max:2000'],
            'imperfections' => ['nullable', 'string', 'max:2000'],
            'process_notes' => ['nullable', 'string', 'max:2000'],
            'scarcity' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:1', 'max:100000'],
        ]);

        return [
            'title' => trim($validated['title']),
            'description' => $validated['description'] ?? null,
            'creator_name' => trim($validated['creator_name']),
            'situation' => $validated['situation'] ?? null,
            'price_cents' => (int) round((float) $validated['price'] * 100),
            'imperfections' => $validated['imperfections'] ?? null,
            'process_notes' => $validated['process_notes'] ?? null,
            'scarcity' => $validated['scarcity'] ?? null,
        ];
    }

    /**
     * One signal row per evidence type; an empty field removes the signal so
     * the score reflects what the creator actually wrote.
     */
    protected function storeSignals(Artifact $artifact, array $data): void
    {
        foreach (Signal::TYPES as $type) {
            $evidence = trim((string) ($data[Signal::EVIDENCE_FIELDS[$type]] ?? ''));

            if ($evidence === '') {
                $artifact->signals()->where('signal_type', $type)->delete();

                continue;
            }

            $artifact->signals()->updateOrCreate(
                ['signal_type' => $type],
                ['evidence_text' => $evidence, 'created_at' => now()]
            );
        }
    }

    protected function authorizeOwner(Artifact $artifact): void
    {
        if ($artifact->ownerUserId() !== Auth::id()) {
            abort(403, 'Only the creator who filed this artifact can edit or remove it.');
        }
    }
}
