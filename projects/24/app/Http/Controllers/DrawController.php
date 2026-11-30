<?php

namespace App\Http\Controllers;

use App\Models\CategoryState;
use App\Models\Draw;
use App\Models\Item;
use App\Models\Reaction;
use App\Models\SavedItem;
use App\Services\DrawEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DrawController extends Controller
{
    public function __construct(private DrawEngine $engine)
    {
    }

    /**
     * "Surprise me". A guest is sent to WorkOS sign-in with the prompt kept
     * in the query string (the PRD's landing behaviour); a signed-in user
     * runs the draw engine, stores the draw, and lands on the draw page.
     */
    public function draw(Request $request): RedirectResponse
    {
        $prompt = trim((string) $request->query('prompt', ''));

        if (Auth::guest()) {
            return redirect(route('auth.start', ['prompt' => $prompt]));
        }

        if ($prompt === '') {
            $prompt = (string) $request->session()->get('prompt', '');
        }

        $draw = $this->engine->draw(Auth::user(), $prompt);

        return redirect(route('draws.show', $draw->id));
    }

    /**
     * The Discovery Draw page: the five cards, each with its category,
     * description, and why it is unexpected.
     */
    public function show(Request $request, Draw $draw): View
    {
        $this->authorizeDraw($request, $draw);

        return view('draw', [
            'draw' => $draw,
            'cards' => $draw->cards()->with('item')->get(),
            'savedItemIds' => SavedItem::where('user_id', $request->user()->id)->pluck('item_id')->all(),
        ]);
    }

    /**
     * Record a reaction to one card. "save" also stores the card in
     * serendipity_saved_items; every reaction updates the user's category
     * state, which the next draw reads.
     */
    public function react(Request $request, Draw $draw): RedirectResponse
    {
        $this->authorizeDraw($request, $draw);

        $validated = $request->validate([
            'item_id' => ['required', 'integer'],
            'reaction' => ['required', 'string', 'in:'.implode(',', Reaction::allowed())],
        ]);

        $card = $draw->cards()->where('item_id', $validated['item_id'])->first();

        if (! $card) {
            return redirect(route('draws.show', $draw->id))
                ->with('error', 'That card is not part of this draw.');
        }

        Reaction::create([
            'user_id' => $request->user()->id,
            'item_id' => $card->item_id,
            'reaction' => $validated['reaction'],
            'created_at' => now(),
        ]);

        if ($validated['reaction'] === Reaction::SAVE) {
            SavedItem::firstOrCreate(
                ['user_id' => $request->user()->id, 'item_id' => $card->item_id],
                ['created_at' => now()],
            );
        }

        CategoryState::record($request->user()->id, $card->category, $validated['reaction']);

        $message = match ($validated['reaction']) {
            Reaction::SAVE => 'Saved "'.($card->item?->title ?? 'card').' to your deck.',
            Reaction::INTERESTING => 'Noted: interesting. The next draw will lean a little toward '.$card->category.'.',
            default => 'Noted: not for me. The next draw will steer away from '.$card->category.'.',
        };

        return redirect(route('draws.show', $draw->id))->with('status', $message);
    }

    /**
     * Draw History: past draws with the prompt, the date, and the
     * categories the draw returned.
     */
    public function history(Request $request): View
    {
        $draws = Draw::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get();

        $categoriesByDraw = [];

        foreach ($draws as $draw) {
            $categoriesByDraw[$draw->id] = $draw->cards()->pluck('category')->all();
        }

        return view('history', [
            'draws' => $draws,
            'categoriesByDraw' => $categoriesByDraw,
        ]);
    }

    private function authorizeDraw(Request $request, Draw $draw): void
    {
        if ($draw->user_id !== $request->user()->id) {
            abort(403, 'This draw belongs to another account.');
        }
    }
}
