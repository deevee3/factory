<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The PRD scoring table: base 10, saved 5, interesting 7, not-for-me 3.
 */
class CategoryWeight extends Model
{
    public $timestamps = false;

    protected $table = 'serendipity_category_weights';

    protected $fillable = [
        'category',
        'base_weight',
        'saved_weight',
        'interesting_weight',
        'not_for_me_weight',
    ];

    protected function casts(): array
    {
        return [
            'base_weight' => 'integer',
            'saved_weight' => 'integer',
            'interesting_weight' => 'integer',
            'not_for_me_weight' => 'integer',
        ];
    }

    /**
     * Weight for a category given what this user has done with it. A
     * category the user saved or marked "not for me" weighs less than an
     * untouched one — the point of the loop is surprise, not reinforcement.
     */
    public function weightFor(?CategoryState $state): int
    {
        if ($state === null) {
            return $this->base_weight;
        }

        // The strongest signal wins; ties fall back to the base weight.
        $counts = [
            'saved' => $state->saved_count,
            'interesting' => $state->interesting_count,
            'not_for_me' => $state->not_for_me_count,
        ];

        arsort($counts);

        $dominant = mb_strtolower(array_key_first($counts));

        return match ($dominant) {
            'saved' => $this->saved_weight,
            'interesting' => $this->interesting_weight,
            'not_for_me' => $this->not_for_me_weight,
            default => $this->base_weight,
        };
    }
}
