<?php

namespace App\Http\Controllers;

use App\Models\FeaturedListing;
use App\Models\SubmissionReview;
use App\Services\LocalOnlyRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessController extends Controller
{
    /**
     * The business dashboard: claimed listings, featured status, subscription
     * status, and the featured story editor. Only signed-in users with a
     * business record get a dashboard — the page says so and points at the
     * submission form if they do not.
     */
    public function index(Request $request, LocalOnlyRule $rule): View
    {
        $user = $request->user();
        $businesses = $user->businesses()->orderBy('created_at')->get();

        $listings = FeaturedListing::whereIn('business_id', $businesses->pluck('id'))
            ->with('item')
            ->orderBy('created_at', 'desc')
            ->get();

        $submissions = SubmissionReview::where('user_id', $user->id)
            ->with('item')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('business/index', [
            'businesses' => $businesses,
            'listings' => $listings,
            'submissions' => $submissions,
            'rule' => $rule,
        ]);
    }

    /**
     * Save the featured story. Writes to local_only_featured_listings and
     * mirrors it onto the item so the directory can show it above free items.
     */
    public function updateStory(FeaturedListing $listing, Request $request): RedirectResponse
    {
        if ($listing->business->user_id !== $request->user()->id) {
            return redirect()->route('business')
                ->with('error', 'That featured listing belongs to another business.');
        }

        $validated = $request->validate([
            'featured_story' => ['required', 'string', 'max:2000'],
        ]);

        $listing->update(['featured_story' => $validated['featured_story']]);
        $listing->item->update(['featured_story' => $validated['featured_story']]);

        return redirect()->route('business')
            ->with('status', 'Featured story saved for "'.$listing->item->name.'".');
    }
}
