<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CooldownAction extends Model
{
    protected $table = 'hangover_cooldown_actions';

    /**
     * The four boundary actions the PRD allows: pause betting/trading for 24
     * hours, set a deposit limit, cash out, or take a break.
     */
    public const ACTIONS = [
        'pause' => '24-hour pause',
        'deposit_limit' => 'Set a deposit limit',
        'cash_out' => 'Cash out',
        'break' => 'Take a break',
    ];

    protected $fillable = [
        'user_id',
        'loss_id',
        'action_type',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    /**
     * Human name for the stored action type. Named actionLabel() because
     * Eloquent reads `$action->label` as a relationship, not a method.
     */
    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action_type] ?? $this->action_type;
    }
}
