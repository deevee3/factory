<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A weekly card set — the Pilot-plan content the factory adds as rows.
 */
class WeeklySet extends Model
{
    public $timestamps = false;

    protected $table = 'serendipity_weekly_sets';

    protected $fillable = ['title', 'week_start', 'published_at', 'created_at'];

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'published_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function items()
    {
        return $this->belongsToMany(Item::class, 'serendipity_weekly_set_items', 'weekly_set_id', 'item_id');
    }
}
