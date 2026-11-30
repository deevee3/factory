<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Item;
use App\Models\Neighborhood;
use App\Models\SubmissionReview;
use App\Services\LocalOnlyRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ListingController extends Controller
{
    /**
     * The submission form. Signed-in users only.
     */
    public function create(): View
    {
        return view('listings/create', [
            'neighborhoods' => Neighborhood::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    /**
     * Submit a local-only item: a pending item row, a pending review row, and
     * a business record for the submitter (the PRD creates the business here
     * so it can later claim a featured listing). The rule tables decide
     * whether the item is shown in the directory.
     */
    public function store(Request $request, LocalOnlyRule $rule): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'neighborhood' => ['required', 'string', 'max:100'],
            'why_only_works_here' => ['required', 'string', 'max:2000'],
            'evidence' => ['required', 'string', 'max:2000'],
        ]);

        $neighborhood = Neighborhood::where('slug', $validated['neighborhood'])
            ->where('is_active', true)
            ->first();

        if (! $neighborhood) {
            return redirect()->route('listings.create')
                ->with('error', 'That neighborhood is not in the directory. Pick one from the list.');
        }

        $item = Item::create([
            'neighborhood_id' => $neighborhood->id,
            'name' => $validated['name'],
            'location' => $validated['location'],
            'why_only_works_here' => $validated['why_only_works_here'],
            'is_featured' => false,
        ]);

        SubmissionReview::create([
            'item_id' => $item->id,
            'user_id' => $request->user()->id,
            'reviewer_status' => 'pending',
        ]);

        Business::firstOrCreate(
            ['user_id' => $request->user()->id],
            ['name' => $validated['name'], 'contact_email' => $request->user()->email, 'status' => 'free'],
        );

        if ($rule->passes($item->ruleText())) {
            return redirect()->route('items.show', $item)
                ->with('status', 'Submitted. "'.$item->name.'" passes the local-only rule and is listed while the review is pending.');
        }

        return redirect()->route('listings.create')
            ->with('error', 'Submitted, but "'.$item->name.'" does not pass the local-only rule (it needs a specific Cincinnati place and nothing that scales). It is stored as pending and not shown in the directory.');
    }
}
