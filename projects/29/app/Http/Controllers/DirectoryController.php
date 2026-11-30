<?php

namespace App\Http\Controllers;

use App\Models\Neighborhood;
use App\Models\Item;
use App\Services\LocalOnlyRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DirectoryController extends Controller
{
    /**
     * The neighborhood directory. Public: a visitor can browse the local-only
     * items without an account. The neighborhood filter comes from
     * local_only_neighborhoods and every item is checked against the
     * local_only_rule_terms table.
     */
    public function index(Request $request, LocalOnlyRule $rule): View|RedirectResponse
    {
        $slug = $request->query('neighborhood');

        $neighborhood = $slug ? Neighborhood::where('slug', $slug)->where('is_active', true)->first() : null;

        if ($slug && ! $neighborhood) {
            return redirect()->route('directory')
                ->with('error', 'No neighborhood called "'.$slug.'". Pick one from the list.');
        }

        return view('directory/index', [
            'neighborhoods' => Neighborhood::where('is_active', true)->orderBy('name')->get(),
            'neighborhood' => $neighborhood,
            'items' => $rule->visibleItems($slug),
            'rule' => $rule,
        ]);
    }

    /**
     * One item. Public. Save and Subscribe need an account.
     */
    public function show(Item $item, LocalOnlyRule $rule): View|RedirectResponse
    {
        if (! $rule->passes($item->ruleText())) {
            return redirect()->route('directory')
                ->with('error', 'That item does not pass the local-only rule, so it is not listed.');
        }

        return view('items/show', [
            'item' => $item,
            'matchedTerms' => $rule->matchedTerms($item->ruleText()),
        ]);
    }

    /**
     * Save an item for the signed-in user (writes a row to local_only_saves).
     */
    public function save(Item $item, Request $request): RedirectResponse
    {
        $request->user()->saves()->firstOrCreate(['item_id' => $item->id]);

        return redirect()->route('items.show', $item)
            ->with('status', 'Saved. "'.$item->name.'" is on your saved list.');
    }
}
