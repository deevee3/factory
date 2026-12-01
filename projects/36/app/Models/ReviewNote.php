<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReviewNote extends Model
{

    // The PRD's tables for this app carry created_at only, so
    // Eloquent's automatic updated_at is turned off here.
    public $timestamps = false;

    protected $table = 'second_act_review_notes';

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    protected $fillable = ['review_id', 'note'];
}
