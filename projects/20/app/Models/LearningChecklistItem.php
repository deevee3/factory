<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningChecklistItem extends Model
{
    protected $table = 'learning_checklist_items';

    protected $fillable = [
        'user_sprint_id',
        'task_order',
        'task_text',
        'completed',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'task_order' => 'integer',
            'completed' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function sprint(): BelongsTo
    {
        return $this->belongsTo(LearningUserSprint::class, 'user_sprint_id');
    }
}
