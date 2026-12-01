<?php

namespace App\Services;

use App\Models\Item;
use App\Models\KeywordRule;
use App\Models\Rule;

/**
 * The server-side rule engine from the PRD.
 *
 * A score is the sum of the rule values behind each flag: +1 for
 * ultra-processed, additives, plastic packaging, plastic exposure, high
 * sugar, and inflammatory ingredients. Bands: 0-1 low concern, 2-3 watch,
 * 4+ swap now. Nothing here is a diagnosis, and the copy says so.
 */
class RuleEngine
{
    public const BAND_LOW = 'low';
    public const BAND_WATCH = 'watch';
    public const BAND_SWAP = 'swap';

    /**
     * Flags for free text, straight from ft_keyword_rules.
     */
    public function flagsForText(string $text): array
    {
        $text = strtolower(trim($text));

        if ($text === '') {
            return [];
        }

        $flags = [];

        foreach (KeywordRule::all() as $rule) {
            if (str_contains($text, strtolower($rule->keyword))) {
                $flags[$rule->flag_name] = true;
            }
        }

        return array_keys($flags);
    }

    /**
     * Score a set of flags against the stored rules.
     */
    public function scoreFor(array $flags): int
    {
        $values = Rule::values();

        $score = 0;

        foreach ($flags as $flag) {
            $score += (int) ($values[$flag] ?? 0);
        }

        return $score;
    }

    public function band(int $score): string
    {
        return match (true) {
            $score >= 4 => self::BAND_SWAP,
            $score >= 2 => self::BAND_WATCH,
            default => self::BAND_LOW,
        };
    }

    public function bandLabel(int $score): string
    {
        return match ($this->band($score)) {
            self::BAND_SWAP => 'Swap now',
            self::BAND_WATCH => 'Watch',
            default => 'Low concern',
        };
    }

    /**
     * Plain-language concern. Every flag is labelled a common concern, never
     * a diagnosis.
     */
    public function concern(int $score): string
    {
        return $this->bandLabel($score).' — common concern, not a diagnosis';
    }

    /**
     * Analyze a stored item (its own flags and swap win), or free text
     * (keyword rules decide).
     */
    public function analyze(string $text, ?Item $item = null): array
    {
        if ($item) {
            $flags = $item->flags();
            $swap = $item->safer_swap;
        } else {
            $flags = $this->flagsForText($text);
            $swap = $flags === []
                ? 'No flags matched — keep an eye on the ingredient list'
                : 'Swap one flagged item for its whole-food version';
        }

        $score = $this->scoreFor($flags);

        return [
            'flags' => $flags,
            'score' => $score,
            'band' => $this->band($score),
            'band_label' => $this->bandLabel($score),
            'concern_text' => $this->concern($score),
            'safer_swap' => $swap,
        ];
    }
}
