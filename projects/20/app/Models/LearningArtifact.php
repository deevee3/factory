<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningArtifact extends Model
{
    protected $table = 'learning_artifacts';

    protected $fillable = [
        'user_sprint_id',
        'title',
        'body',
        'file_path',
        'submitted_at',
        'review_status',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
        ];
    }

    public function sprint(): BelongsTo
    {
        return $this->belongsTo(LearningUserSprint::class, 'user_sprint_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(LearningReview::class, 'artifact_id')->latest();
    }
}
