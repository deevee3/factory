<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One draw attempt: the prompt the user typed and the cards it returned.
 */
class Draw extends Model
{
    public $timestamps = false;

    protected $table = 'serendipity_draws';

    protected $fillable = ['user_id', 'prompt', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function cards()
    {
        return $this->hasMany(DrawCard::class, 'draw_id')->orderBy('position');
    }
}
