<?php

namespace App\Services;

use App\Models\AskRequest;
use App\Models\Recommendation;
use App\Models\Rule;

/**
 * Deterministic matching, exactly as the PRD's rules table describes:
 * the first row matching city, occasion, budget band, vibe and dietary need
 * wins. If nothing matches exactly, fields are given up in the order the
 * rules record — dietary need, then vibe, then budget band — leaving
 * city and occasion standing. No ranking, no learning, no live search.
 */
class RecommendationMatcher
{
    public function match(AskRequest $ask): ?Recommendation
    {
        $required = Rule::matchFields();

        if ($required === []) {
            return null;
        }

        $exact = Recommendation::matching($required, $ask);

        if ($exact !== null) {
            return $exact;
        }

        foreach (Rule::relaxationOrder() as $field) {
            $required = array_values(array_diff($required, [$field]));

            if ($required === []) {
                break;
            }

            $fallback = Recommendation::matching($required, $ask);

            if ($fallback !== null) {
                return $fallback;
            }
        }

        return null;
    }
}
