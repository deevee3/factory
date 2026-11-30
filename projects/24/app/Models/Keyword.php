<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A keyword from the PRD keyword map: "tool" boosts Tools by 3.
 */
class Keyword extends Model
{
    public $timestamps = false;

    protected $table = 'serendipity_keywords';

    protected $fillable = ['keyword', 'category', 'boost'];

    protected function casts(): array
    {
        return ['boost' => 'integer'];
    }

    /**
     * Boosts for the given prompt, keyed by category.
     */
    public static function boostsFor(string $prompt): array
    {
        $prompt = mb_strtolower(trim($prompt));

        $boosts = [];

        foreach (self::all() as $keyword) {
            if ($prompt !== '' && str_contains($prompt, $keyword->keyword)) {
                $boosts[$keyword->category] = ($boosts[$keyword->category] ?? 0) + $keyword->boost;
            }
        }

        return $boosts;
    }
}
