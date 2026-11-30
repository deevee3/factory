<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A discovery card. Base-deck cards have no weekly_set_id; weekly-set cards
 * belong to a published set and are only drawn/exported by Pilot users.
 */
class Item extends Model
{
    public $timestamps = false;

    protected $table = 'serendipity_items';

    protected $fillable = [
        'category',
        'title',
        'description',
        'why_unexpected',
        'active',
        'weekly_set_id',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'weekly_set_id' => 'integer',
        ];
    }

    /**
     * Cards the free plan can draw: the seeded 20-card deck.
     */
    public static function baseDeck(): array
    {
        return self::where('active', true)
            ->whereNull('weekly_set_id')
            ->get()
            ->all();
    }

    /**
     * Every card a Pilot user may be drawn from: deck plus weekly sets.
     */
    public static function fullDeck(): array
    {
        return self::where('active', true)->get()->all();
    }
}
