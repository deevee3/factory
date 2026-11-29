<?php

namespace App\Services;

use App\Models\Card;
use App\Models\Team;

/**
 * SpendGate's rule engine: score a spend request against the team's enabled
 * rules and apply the PRD's decision rule.
 *
 * Scoring table (PRD "Rules and seed data"):
 *   amount > remaining budget            +100
 *   amount > daily limit                 +60
 *   merchant category in denied list     +80
 *   merchant name contains fraud keyword +40
 *   amount > 50% of the card's monthly budget +20
 *   allowed category and within budget    0
 *
 * Decision rule:
 *   amount > remaining budget  -> deny
 *   score >= 80                -> deny and flag
 *   score >= 40                -> limit to min(remaining budget, daily limit, max amount)
 *   score < 40                 -> approve
 */
class RuleEngine
{
    public function __construct(private Team $team)
    {
    }

    /**
     * @return array{score: int, decision: string, approved_amount: float, reasons: array<string>}
     */
    public function evaluate(Card $card, float $amount, string $merchant, ?string $category): array
    {
        $denied = $this->categoryNames('denied');
        $allowed = $this->categoryNames('allowed');
        $fraudKeywords = $this->fraudKeywords();
        $remaining = (float) $card->remaining_budget;
        $normalisedMerchant = strtolower($merchant);
        $normalisedCategory = strtolower(trim((string) $category));

        $overDailyLimit = $amount > (float) $card->daily_limit;

        $score = 0;
        $reasons = [];

        foreach ($this->team->rules()->where('enabled', true)->get() as $rule) {
            $matched = match ($rule->condition_type) {
                'amount_over_budget' => $amount > $remaining,
                'amount_over_daily_limit' => $overDailyLimit,
                'denied_category' => $normalisedCategory !== '' && in_array($normalisedCategory, $denied, true),
                'fraud_keyword' => $this->containsAny($normalisedMerchant, $fraudKeywords),
                // The PRD's scoring table stacks every matching condition. The
                // budget share is measured against the card's monthly budget, so
                // the PRD's seed sample (AWS $250 on a $500 card scoring 60) is
                // the engine's real output as the budget draws down.
                'amount_over_half_budget' => $amount > (float) $card->monthly_budget * ($this->percent($rule->condition_value) / 100),
                'allowed_category' => $normalisedCategory !== ''
                    && in_array($normalisedCategory, $allowed, true)
                    && $amount <= $remaining,
                default => false,
            };

            if (! $matched) {
                continue;
            }

            $score += (int) $rule->score;

            if ((int) $rule->score > 0) {
                $reasons[] = $rule->condition_type.' (+'.$rule->score.')';
            }
        }

        if ($amount > $remaining) {
            return [
                'score' => $score,
                'decision' => 'deny',
                'approved_amount' => 0.0,
                'reasons' => $reasons,
            ];
        }

        if ($score >= 80) {
            return [
                'score' => $score,
                'decision' => 'deny',
                'approved_amount' => 0.0,
                'reasons' => $reasons,
            ];
        }

        if ($score >= 40) {
            $approved = min($remaining, (float) $card->daily_limit, (float) $card->max_amount);

            return [
                'score' => $score,
                'decision' => 'limit',
                'approved_amount' => $approved,
                'reasons' => $reasons,
            ];
        }

        return [
            'score' => $score,
            'decision' => 'approve',
            'approved_amount' => $amount,
            'reasons' => $reasons,
        ];
    }

    /**
     * Severity for a fraud flag raised by a denied request: a denied merchant
     * category is high, a fraud keyword alone is medium.
     */
    public function flagSeverity(array $reasons): string
    {
        return in_array('denied_category (+80)', $reasons, true) ? 'high' : 'medium';
    }

    private function categoryNames(string $status): array
    {
        return $this->team->merchantCategories()
            ->where('enabled', true)
            ->where('status', $status)
            ->pluck('name')
            ->map(fn (string $name): string => strtolower($name))
            ->all();
    }

    private function fraudKeywords(): array
    {
        return $this->team->keywords()
            ->where('enabled', true)
            ->where('type', 'fraud')
            ->pluck('keyword')
            ->map(fn (string $keyword): string => strtolower($keyword))
            ->all();
    }

    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if ($needle !== '' && str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function percent(?string $value): float
    {
        return $value === null || $value === '' ? 50.0 : (float) $value;
    }
}
