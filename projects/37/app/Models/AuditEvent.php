<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditEvent extends Model
{
    protected $table = 'undo_ledger_audit_events';

    /*
     * Append-only on purpose: the app never updates or deletes audit rows,
     * so there is nothing to write here beyond creating them.
     */
    protected $fillable = [
        'action_id',
        'team_id',
        'event_type',
        'user_id',
        'status_before',
        'status_after',
        'reason',
    ];

    public function action(): BelongsTo
    {
        return $this->belongsTo(Action::class, 'action_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
