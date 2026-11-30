<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningReview extends Model
{
    protected $table = 'learning_reviews';

    protected $fillable = [
        'artifact_id',
        'reviewer_id',
        'feedback',
        'next_sprint_goal',
    ];

    public function artifact(): BelongsTo
    {
        return $this->belongsTo(LearningArtifact::class, 'artifact_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(LearningUser::class, 'reviewer_id');
    }
}
