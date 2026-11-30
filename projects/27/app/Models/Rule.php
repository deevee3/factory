<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * hold_agent_rules — the keyword rules an admin edits in the rule editor.
 * alert_rule: `alert`, `approve_reject`, or `none`.
 */
class Rule extends Model
{
    public const ALERT_RULES = ['alert', 'approve_reject', 'none'];

    // hold_agent_rules has a single created_at column (no updated_at).
    public $timestamps = false;

    protected $table = 'hold_agent_rules';

    protected $fillable = [
        'keyword',
        'scenario',
        'hold_seconds',
        'outcome',
        'needs_user',
        'alert_rule',
    ];

    protected function casts(): array
    {
        return [
            'hold_seconds' => 'integer',
        ];
    }
}
