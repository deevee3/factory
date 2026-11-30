<?php

namespace App\Services;

use App\Models\Item;
use App\Models\RuleTerm;
use Illuminate\Support\Collection;

/**
 * The local-only rule, read from local_only_rule_terms. No page hard-codes
 * what counts as local: the directory and the submission flow both ask this
 * service, and changing the seeded terms changes what the app shows.
 */
class LocalOnlyRule
{
    /**
     * An item is local-only when its text names a specific Cincinnati place
     * (an include term) and does not claim to be replicable anywhere
     * (no exclude term).
     */
    public function passes(string $text): bool
    {
        $text = strtolower($text);

        foreach ($this->terms('exclude') as $term) {
            if (str_contains($text, $term)) {
                return false;
            }
        }

        foreach ($this->terms('include') as $term) {
            if (str_contains($text, $term)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Which include terms matched, for the "why this is local" line on the
     * directory and the submission status.
     */
    public function matchedTerms(string $text): array
    {
        $text = strtolower($text);

        return array_values(array_filter(
            $this->terms('include'),
            fn (string $term): bool => str_contains($text, $term),
        ));
    }

    /**
     * Items that pass the rule, featured first. Pass a neighborhood slug to
     * filter the directory by neighborhood.
     */
    public function visibleItems(?string $neighborhoodSlug = null): Collection
    {
        $query = Item::query()
            ->join('local_only_neighborhoods as n', 'n.id', '=', 'local_only_items.neighborhood_id')
            ->where('n.is_active', true);

        if ($neighborhoodSlug) {
            $query->where('n.slug', $neighborhoodSlug);
        }

        return $query
            ->select('local_only_items.*')
            ->orderByDesc('local_only_items.is_featured')
            ->orderByDesc('local_only_items.id')
            ->get()
            ->filter(fn (Item $item): bool => $this->passes($item->ruleText()));
    }

    protected function terms(string $type): array
    {
        return RuleTerm::where('rule_type', $type)
            ->pluck('term')
            ->map(fn (string $term): string => strtolower($term))
            ->all();
    }
}
