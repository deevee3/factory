<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditEvent extends Model
{
        /**
     * These tables record a single created_at (the PRD's data model), not
     * Laravel's created_at/updated_at pair.
     */
    public $timestamps = false;

    protected $table = 'spendgate_audit_events';

    protected $fillable = [
        'team_id',
        'actor',
        'action',
        'request_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
