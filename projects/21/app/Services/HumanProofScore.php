<?php

namespace App\Services;

use App\Models\Artifact;
use App\Models\Rule;
use App\Models\Score;

/**
 * Server-side human-proof scoring.
 *
 * Nothing about the score is hard-coded: every delta comes from a row in
 * human_artifacts_rules, and every rule is matched against the evidence the
 * app stored for the artifact (its title, description, creator story, and
 * the signal rows). The score and badge are then stored in
 * human_artifacts_scores so pages read a stored value rather than a static
 * badge.
 */
class HumanProofScore
{
    public const BADGE_PREMIUM = 'Human-made premium';
    public const BADGE_NEEDS_MORE = 'Human-made, needs more proof';
    public const BADGE_NOT_ENOUGH = 'Not enough proof';

    /**
     * The three badges the marketplace filter offers.
     *
     * @return array<int, string>
     */
    public static function badges(): array
    {
        return [self::BADGE_PREMIUM, self::BADGE_NEEDS_MORE, self::BADGE_NOT_ENOUGH];
    }

    /**
     * PRD badge rule: 6 or higher premium, 4-5 needs more proof, 3 or lower
     * not enough proof.
     */
    public static function badgeFor(int $score): string
    {
        if ($score >= 6) {
            return self::BADGE_PREMIUM;
        }

        return $score >= 4 ? self::BADGE_NEEDS_MORE : self::BADGE_NOT_ENOUGH;
    }

    /**
     * Apply every stored rule to the artifact and store the result.
     */
    public function computeAndStore(Artifact $artifact): Score
    {
        $corpus = self::lower($this->evidenceText($artifact));

        $score = 0;

        foreach (Rule::all() as $rule) {
            if (self::ruleMatches($rule, $artifact, $corpus)) {
                $score += (int) $rule->score_delta;
            }
        }

        return Score::updateOrCreate(
            ['artifact_id' => $artifact->id],
            ['score' => $score, 'badge' => self::badgeFor($score), 'computed_at' => now()]
        );
    }

    /**
     * Everything the rules are matched against: the artifact's own words,
     * the creator's name and situation, and every stored signal.
     */
    protected function evidenceText(Artifact $artifact): string
    {
        $creator = $artifact->creator;

        return implode("\n", [
            $artifact->title,
            $artifact->description,
            $creator?->name,
            $creator?->situation,
            ...$artifact->signals->pluck('evidence_text')->all(),
        ]);
    }

    /**
     * A rule applies when its signal type is present in the evidence.
     *
     * Creator context is the one rule with no quoted phrases: it applies when
     * both the creator name and the situation are recorded.
     */
    private static function ruleMatches(Rule $rule, Artifact $artifact, string $corpus): bool
    {
        if ($rule->signal_type === 'creator_context') {
            return trim((string) $artifact->creator?->name) !== ''
                && trim((string) $artifact->creator?->situation) !== '';
        }

        foreach ($rule->keywords() as $keyword) {
            if ($keyword !== '' && str_contains($corpus, $keyword)) {
                return true;
            }
        }

        return false;
    }

    private static function lower(?string $text): string
    {
        return strtolower($text ?? '');
    }
}
