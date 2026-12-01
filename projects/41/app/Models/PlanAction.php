<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanAction extends Model
{
    protected $table = 'ownpath_plan_actions';

    protected $fillable = ['plan_id', 'action_name', 'done', 'completed_at'];

    protected $casts = [
        'done' => 'boolean',
        'completed_at' => 'datetime',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    /**
     * Toggle a checklist step. "done" and "completed_at" move together so the
     * progress score can never count a step that has no completion date.
     */
    public function toggle(): void
    {
        $this->done = ! $this->done;
        $this->completed_at = $this->done ? now() : null;
        $this->save();
    }
}
