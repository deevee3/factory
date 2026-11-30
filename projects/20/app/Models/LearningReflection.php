<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningReflection extends Model
{
    protected $table = 'learning_reflections';

    protected $fillable = [
        'user_sprint_id',
        'reflection_text',
    ];

    public function sprint(): BelongsTo
    {
        return $this->belongsTo(LearningUserSprint::class, 'user_sprint_id');
    }
}
