<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The PRD's asset keyword map: keyword → equity share and next action, plus
 * the seed checklist steps for that keyword. Rows are seeded in PRD order, so
 * a keyword that belongs to two groups ("lease" appears in both the rent and
 * the car group) resolves to the first rule — the rent group.
 */
class KeywordRule extends Model
{
    protected $table = 'ownpath_keyword_rules';

    // Seed rules: keyword, equity_share, next_action, default_actions (PRD columns).
    public $timestamps = false;

    protected $fillable = ['keyword', 'equity_share', 'next_action', 'default_actions'];

    /**
     * Match the expense text against the seeded keyword rules.
     *
     * Whole words only: "rental" is its own rule (25%), not a hit on "rent".
     * Words are scanned in the order they appear, and rules are checked in
     * seed order, so a word that belongs to two groups ("lease" is in both
     * the rent and the car group) resolves to the first rule — the rent group.
     * The 'default' rule is seeded last.
     */
    public static function for(string $text): ?KeywordRule
    {
        $words = preg_split('/[^a-z0-9]+/', strtolower(trim($text)), -1, PREG_SPLIT_NO_EMPTY);
        $rules = self::all();

        foreach ($words as $word) {
            foreach ($rules as $rule) {
                if ($rule->keyword === $word) {
                    return $rule;
                }
            }
        }

        return self::where('keyword', 'default')->first() ?? self::defaultRule();
    }

    /**
     * The PRD default rule, used when the rules have not been seeded yet
     * (php artisan migrate --seed puts them in the database).
     */
    public static function defaultRule(): KeywordRule
    {
        return new KeywordRule([
            'keyword' => 'default',
            'equity_share' => 10,
            'next_action' => 'Identify one recurring expense and ask for a buyout, resale, or shared-ownership option.',
            'default_actions' => 'Identify one recurring expense|Ask for buyout, resale, or shared-ownership option',
        ]);
    }
}
