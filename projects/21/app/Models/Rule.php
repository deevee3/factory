<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A scoring rule from the PRD rules table: which signal type it applies to,
 * the rule text shown in the app, and the score it adds or subtracts.
 */
class Rule extends Model
{
    protected $table = 'human_artifacts_rules';

    protected $fillable = ['signal_type', 'rule_text', 'score_delta'];

    public $timestamps = false;

    /**
     * The quoted phrases the rule looks for, e.g. "uneven", "ink bleed".
     *
     * @return array<int, string>
     */
    public function keywords(): array
    {
        preg_match_all('/"([^"]+)"/', $this->rule_text, $matches);

        return array_map(
            fn (string $keyword): string => strtolower(trim($keyword)),
            $matches[1] ?? []
        );
    }
}
