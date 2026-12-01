<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\User;
use App\Models\UserItem;
use App\Services\RuleEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function __construct(private RuleEngine $engine)
    {
    }

    /**
     * Item lookup: search the item database or add a food, product, or habit.
     * The score is computed server-side from ft_rules and ft_keyword_rules.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = trim((string) $request->query('q', ''));

        $results = collect();
        $analysis = null;

        if ($query !== '') {
            $matches = Item::visibleTo($user)
                ->where('name', 'like', '%'.$query.'%')
                ->orderBy('score', 'desc')
                ->limit(20)
                ->get();

            if ($matches->isEmpty()) {
                $analysis = $this->engine->analyze($query);
            } else {
                foreach ($matches as $item) {
                    $results[] = [
                        'item' => $item,
                        'analysis' => $this->engine->analyze($item->name, $item),
                    ];
                }
            }
        }

        return view('items/index', [
            'user' => $user,
            'query' => $query,
            'results' => $results,
            'analysis' => $analysis,
            'samples' => Item::where('source_type', 'sample')->orderBy('score', 'desc')->get(),
        ]);
    }

    /**
     * Add a food, product, or habit to the item database. The keyword rules
     * score it; the user then saves it or tries a swap.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $name = trim($validated['name']);

        $existing = Item::visibleTo($request->user())
            ->where('name', 'like', '%'.$name.'%')
            ->first();

        if ($existing) {
            return redirect()->route('items.show', $existing)
                ->with('status', '"'.$existing->name.'" is already in the database.');
        }

        $analysis = $this->engine->analyze($name);

        $item = Item::create([
            'name' => $name,
            'flags_json' => $analysis['flags'],
            'score' => $analysis['score'],
            'concern_text' => $analysis['concern_text'],
            'safer_swap' => $analysis['safer_swap'],
            'source_type' => 'user',
        ]);

        return redirect()->route('items.show', $item)
            ->with('status', 'Added "'.$item->name.'". Score: '.$item->score.' ('.$analysis['band_label'].').');
    }

    /**
     * Item detail: why it is flagged and what to change. Sample items are
     * public; the rest of the database needs a signed-in account, and the
     * full database needs the Pilot plan.
     */
    public function show(Request $request, Item $item): RedirectResponse|View
    {
        if (! $request->user() && $item->source_type !== 'sample') {
            return redirect()->route('login')
                ->with('error', 'That item is part of the full database. Sign in with Albert Pass to see it.');
        }

        if (
            $request->user()
            && ! $request->user()->isPaid()
            && $item->source_type === 'seed'
        ) {
            return redirect()->route('billing')
                ->with('error', 'The full item database is part of the Pilot plan. Upgrade to open it.');
        }

        return view('items/show', [
            'item' => $item,
            'analysis' => $this->engine->analyze($item->name, $item),
            'saved' => $request->user()
                ? UserItem::where('user_id', $request->user()->id)->where('item_id', $item->id)->first()
                : null,
        ]);
    }

    /**
     * Save an item to the user's plate list (free plan: 5 items).
     */
    public function save(Request $request, Item $item): RedirectResponse
    {
        $user = $request->user();

        if (UserItem::where('user_id', $user->id)->where('item_id', $item->id)->exists()) {
            return redirect()->route('items.show', $item)
                ->with('status', '"'.$item->name.'" is already saved.');
        }

        if (! $user->canSaveMoreItems()) {
            return redirect()->route('billing')
                ->with('error', 'The free plan saves '.$User::FREE_ITEM_LIMIT.' items. Upgrade to the Pilot plan for unlimited saves.');
        }

        UserItem::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'saved_at' => now(),
            'notes' => $request->input('notes'),
        ]);

        return redirect()->route('items.show', $item)
            ->with('status', 'Saved "'.$item->name.'".');
    }
}
