<?php

namespace App\Http\Controllers;

use App\Models\Artifact;
use App\Models\Audit;
use App\Models\ExitPlan;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArtifactController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('artifacts/index', [
            'artifacts' => $user->artifacts,
            'latestPlan' => ExitPlan::latestForUser($user),
            'reviewPaid' => $user->hasPaidPlan('review'),
        ]);
    }

    public function show(Request $request, Artifact $artifact): View
    {
        $this->ownedArtifact($request, $artifact);

        return view('artifacts/show', [
            'artifact' => $artifact,
            'reviewPaid' => $request->user()->hasPaidPlan('review'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'url' => ['nullable', 'url', 'max:500'],
            'exit_plan_id' => ['nullable', 'integer'],
        ]);

        $user = $request->user();

        $artifact = Artifact::create([
            'user_id' => $user->id,
            'exit_plan_id' => $validated['exit_plan_id'] ?? ExitPlan::latestForUser($user)?->id,
            'title' => trim($validated['title']),
            'type' => $validated['type'] ?? null,
            'description' => $validated['description'] ?? null,
            'url' => $validated['url'] ?? null,
            'status' => 'draft',
        ]);

        return redirect()->route('artifacts.show', $artifact)
            ->with('status', 'Artifact saved.');
    }

    /**
     * Submit for review: an artifact can only enter the queue when the user
     * has a paid review order; otherwise they are sent to Billing.
     */
    public function submitReview(Request $request, Artifact $artifact): RedirectResponse
    {
        $this->ownedArtifact($request, $artifact);

        $order = Order::paidFor($request->user(), 'review');

        if (! $order) {
            return redirect()->route('billing')
                ->with('error', 'Review submission needs a paid review order. Buy the $126 one-hour review, then submit the artifact.');
        }

        $review = Review::createFor($artifact, $order);
        $artifact->update(['status' => 'submitted']);

        return redirect()->route('reviews.show', $review)
            ->with('status', 'Artifact submitted for review.');
    }

    protected function ownedArtifact(Request $request, Artifact $artifact): void
    {
        if ($artifact->user_id !== $request->user()->id) {
            abort(404, 'That artifact is not yours.');
        }
    }
}
