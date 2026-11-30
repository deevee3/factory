<?php

namespace App\Models;

use App\Models\Concerns\HasDueStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    use HasDueStatus;

    protected $table = 'careloop_appointments';

    protected $fillable = [
        'workspace_id',
        'provider',
        'date',
        'time',
        'location',
        'status',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'workspace_id');
    }

    protected function dueDate(): ?Carbon
    {
        return $this->date;
    }
}
