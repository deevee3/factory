<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReviewNote extends Model
{
    protected $table = 'exit_ramp_review_notes';

    // The PRD data model gives these tables a created_at column only.
    const UPDATED_AT = null;

    protected $fillable = ['review_id', 'note'];

    public function review()
    {
        return $this->belongsTo(Review::class);
    }
}
