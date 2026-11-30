<?php

namespace App\Models;

use App\Models\Concerns\HasDueStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Medication extends Model
{
    use HasDueStatus;

    protected $table = 'careloop_medications';

    protected $fillable = [
        'workspace_id',
        'medication_name',
        'dose',
        'frequency',
        'refill_due_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'refill_due_date' => 'date',
    ];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'workspace_id');
    }

    protected function dueDate(): ?Carbon
    {
        return $this->refill_due_date;
    }
}
