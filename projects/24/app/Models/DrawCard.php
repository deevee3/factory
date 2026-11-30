<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One card returned by a draw, in the order it was drawn.
 */
class DrawCard extends Model
{
    public $timestamps = false;

    protected $table = 'serendipity_draw_cards';

    protected $fillable = ['draw_id', 'item_id', 'position', 'category', 'created_at'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }
}
