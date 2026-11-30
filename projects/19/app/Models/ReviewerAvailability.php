<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReviewerAvailability extends Model
{
    protected $table = 'hookline_reviewer_availability';

    protected $fillable = [
        'reviewer_id',
        'max_deliverables',
        'active_hours',
    ];

    public function reviewer()
    {
        return $this->belongsTo(Reviewer::class, 'reviewer_id');
    }
}
