<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pilot limits enforced by app queries, not by hiding buttons (PRD:
 * home_anchor_pilot_limits).
 */
class PilotLimit extends Model
{
    protected $table = 'home_anchor_pilot_limits';

    protected $fillable = [
        'org_id',
        'max_clients',
        'paid_status',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'date',
        ];
    }
}
