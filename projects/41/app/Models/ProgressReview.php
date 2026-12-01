<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressReview extends Model
{
    protected $table = 'ownpath_progress_reviews';

    protected $fillable = ['plan_id', 'month_number', 'notes', 'score_snapshot'];

    protected $casts = [
        'month_number' => 'integer',
        'score_snapshot' => 'integer',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }
}
