<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A card the user saved. Saved cards stay even after a subscription ends.
 */
class SavedItem extends Model
{
    public $timestamps = false;

    protected $table = 'serendipity_saved_items';

    protected $fillable = ['user_id', 'item_id', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }
}
