<?php

namespace App\Services;

use App\Models\CategoryState;
use App\Models\CategoryWeight;
use App\Models\Draw;
use App\Models\DrawCard;
use App\Models\Item;
use App\Models\Keyword;
use App\Models\User;

/**
 * The draw engine, following the PRD's explicit draw rules:
 *
 * 1. Compute each category's weight from the keyword map and the scoring
 *    table (base 10, saved 5, interesting 7, not-for-me 3).
 * 2. Draw 5 cards.
 * 3. Never repeat a category more than twice in a row.
 * 4. If no eligible category remains, reset the row constraint and keep
 *    drawing.
 *
 * Saved and rejected categories weigh less than untouched ones, so the
 * next draw moves sideways instead of feeding back what the user already
 * clicked — the whole point of the app.
 */
class DrawEngine
{
    public const CARDS_PER_DRAW = 5;
    public const MAX_SAME_CATEGORY_IN_A_ROW = 2;

    /**
     * Run one draw and store it in the shared database.
     *
     * $pick is the category chooser: it receives the eligible
     * category => weight pairs and returns one category. The default is a
     * weighted random pick; tests pass their own chooser so the rules can
     * be asserted exactly.
     */
    public function draw(User $user, string $prompt, ?callable $pick = null): Draw
    {
        $prompt = trim($prompt);

        $pool = $user->isPilot() ? Item::fullDeck() : Item::baseDeck();
        $weights = $this->categoryWeights($user, $prompt);

        $remaining = [];
        foreach ($pool as $item) {
            $remaining[$item->category][] = $item;
        }

        $pick ??= function (array $candidates): string {
            $total = array_sum($candidates);

            if ($total <= 0) {
                return array_key_first($candidates);
            }

            $roll = mt_rand(1, $total);

            foreach ($candidates as $category => $weight) {
                if ($roll <= $weight) {
                    return $category;
                }

                $roll -= $weight;
            }

            return array_key_first($candidates);
        };

        $draw = Draw::create([
            'user_id' => $user->id,
            'prompt' => $prompt,
            'created_at' => now(),
        ]);

        $sequence = [];

        for ($position = 1; $position <= self::CARDS_PER_DRAW; $position++) {
            $candidates = $this->eligibleCategories($remaining, $weights, $sequence);

            // Rule 4: nothing is eligible under the row constraint, so
            // reset the constraint and continue drawing.
            if ($candidates === []) {
                $candidates = array_filter(
                    $weights,
                    fn (string $category) => ! empty($remaining[$category] ?? []),
                );
            }

            if ($candidates === []) {
                break; // the deck is exhausted
            }

            $category = $pick($candidates);
            $index = array_rand($remaining[$category]);
            $item = $remaining[$category][$index];
            unset($remaining[$category][$index]);

            DrawCard::create([
                'draw_id' => $draw->id,
                'item_id' => $item->id,
                'position' => $position,
                'category' => $category,
                'created_at' => now(),
            ]);

            $sequence[] = $category;
        }

        $user->settings()->update(['last_draw_at' => now()]);

        return $draw;
    }

    /**
     * Each category's weight: the scoring-table weight for how the user has
     * treated it, plus the keyword boosts found in the prompt.
     */
    public function categoryWeights(User $user, string $prompt): array
    {
        $states = CategoryState::where('user_id', $user->id)
            ->get()
            ->keyBy('category');

        $boosts = Keyword::boostsFor($prompt);

        $weights = [];

        foreach (CategoryWeight::all() as $weight) {
            $weights[$weight->category] = $weight->weightFor($states[$weight->category] ?? null)
                + ($boosts[$weight->category] ?? 0);
        }

        return $weights;
    }

    /**
     * Categories that still have cards and are not blocked by the
     * "no more than twice in a row" rule.
     */
    private function eligibleCategories(array $remaining, array $weights, array $sequence): array
    {
        $eligible = [];

        foreach ($weights as $category => $weight) {
            if (empty($remaining[$category] ?? [])) {
                continue;
            }

            if (count($sequence) >= 2
                && $sequence[count($sequence) - 1] === $category
                && $sequence[count($sequence) - 2] === $category) {
                continue;
            }

            $eligible[$category] = $weight;
        }

        return $eligible;
    }
}
