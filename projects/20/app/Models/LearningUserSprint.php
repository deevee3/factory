<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LearningUserSprint extends Model
{
    protected $table = 'learning_user_sprints';

    protected $fillable = [
        'user_id',
        'sprint_id',
        'goal_text',
        'level',
        'time_hours',
        'status',
        'progress_percent',
        'next_action',
        'checkpoint_completed',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'progress_percent' => 'integer',
            'time_hours' => 'integer',
            'checkpoint_completed' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(LearningUser::class, 'user_id');
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(LearningSprint::class, 'sprint_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(LearningChecklistItem::class, 'user_sprint_id')->orderBy('task_order');
    }

    public function artifact(): HasOne
    {
        return $this->hasOne(LearningArtifact::class, 'user_sprint_id');
    }

    public function reflection(): HasOne
    {
        return $this->hasOne(LearningReflection::class, 'user_sprint_id');
    }

    /**
     * Progress bar rule: completed checklist items / total items x 100,
     * stored on the sprint row. Also refreshes status and the next action.
     */
    public function syncState(): void
    {
        $total = $this->items()->count();
        $done = $this->items()->where('completed', true)->count();

        $this->progress_percent = $total > 0 ? (int) round($done / $total * 100) : 0;

        $artifact = $this->artifact;
        $allDone = $total > 0 && $done === $total;

        if ($artifact && $allDone && $this->status !== 'reviewed') {
            $this->status = 'completed';
            $this->completed_at = $this->completed_at ?? now();
        }

        $this->next_action = self::nextAction($this->checkpoint_completed, $artifact !== null);

        $this->save();
    }

    /**
     * Next Action Rule from the PRD.
     */
    public static function nextAction(bool $checkpointComplete, bool $artifactComplete): string
    {
        if ($checkpointComplete && $artifactComplete) {
            return 'Book the next sprint: choose the next goal from the Sprint Generation Rule table.';
        }

        if (! $checkpointComplete) {
            return 'Finish the checkpoint: submit the artifact.';
        }

        return 'Add the checkpoint evidence: attach the artifact file or paste the artifact text.';
    }
}
