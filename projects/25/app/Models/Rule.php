<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The anchor-to-action rule table shipped with the app (PRD: home_anchor_rules).
 * Matching is case-insensitive: exact keyword first, then the default rule
 * stored with is_default = true.
 */
class Rule extends Model
{
    protected $table = 'home_anchor_rules';

    protected $fillable = [
        'keyword',
        'next_action',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    /**
     * The rule that applies to a typed keyword. An empty or unmatched keyword
     * falls back to the default rule, so there is always a next action.
     */
    public static function matching(?string $keyword): Rule
    {
        $keyword = trim((string) $keyword);

        if ($keyword !== '') {
            $rule = static::where('is_default', false)
                ->whereRaw('LOWER(keyword) = ?', [strtolower($keyword)])
                ->first();

            if ($rule) {
                return $rule;
            }
        }

        return static::where('is_default', true)->firstOrFail();
    }

    public static function keywordRules()
    {
        return static::where('is_default', false)->orderBy('keyword')->get();
    }
}
