<?php

namespace App\Services;

use App\Models\AdCreative;
use App\Models\BodyMap;
use App\Models\KeywordMap;
use App\Models\VariationRule;

/**
 * AdLoop's rule engine: turn a selected winning creative into N variation
 * briefs using the rules and phrase maps in the database (PRD: "Generate
 * applies variation rules ... preview grid renders 5/20/100 rows").
 *
 * No live ad-account data is read here — the app never connects to Meta
 * (PRD "Out of scope"). Every phrase comes from a stored rule or map, so
 * editing the rule library changes future packs.
 */
class BriefGenerator
{
    /**
     * Formats cycled when a pack runs past the 5 seeded variation rules.
     */
    private const CYCLE_FORMATS = ['Static image', 'Carousel', 'UGC-style'];

    /**
     * @return array<int, array<string, string|int|null>>
     */
    public function generate(AdCreative $winner, int $count): array
    {
        $rules = VariationRule::orderBy('variation_number')->get();
        $ruleCount = $rules->count();

        if ($ruleCount === 0) {
            return [];
        }

        // Rule names in the library are free text ("checklist", "Curiosity"),
        // so phrase maps are matched case-insensitively.
        $hooks = KeywordMap::all()->groupBy(fn (KeywordMap $map) => strtolower($map->hook_type));
        $bodies = BodyMap::all()->groupBy(fn (BodyMap $map) => strtolower($map->body_type));

        $briefs = [];

        for ($number = 1; $number <= $count; $number++) {
            $rule = $rules[($number - 1) % $ruleCount];
            $cycle = intdiv($number - 1, $ruleCount) + 1;

            $briefs[] = [
                'variation_number' => $number,
                'hook' => $rule->hook_rule === 'keep'
                    ? $winner->hook
                    : $this->firstPhrase($hooks, $rule->hook_rule),
                'body' => $rule->body_rule === 'keep'
                    ? $winner->body
                    : $this->firstPhrase($bodies, $rule->body_rule),
                'cta' => $rule->cta_rule,
                // The first pass of the five rules keeps the winner's own format
                // (PRD sample: all five rows are "Static image"); past variation 5
                // the formats cycle Static image -> Carousel -> UGC-style.
                'format' => $cycle === 1
                    ? ($winner->format ?? 'Static image')
                    : self::CYCLE_FORMATS[($number - $ruleCount - 1) % count(self::CYCLE_FORMATS)],
                'preview_label' => $cycle === 1
                    ? $rule->preview_label
                    : $rule->preview_label.' #'.$cycle,
            ];
        }

        return $briefs;
    }

    /**
     * The first phrase stored for a rule type. Falls back to the raw rule
     * name when the map has no entry for it, so an edit that empties a map
     * degrades visibly instead of producing empty briefs.
     */
    private function firstPhrase($grouped, string $type): string
    {
        return ($grouped[$type] ?? collect())->first()?->phrase ?? $type;
    }
}
