<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * hold_agent_payments — one row per Stripe charge or subscription event.
 * status: pending, completed, failed, refunded.
 */
class Payment extends Model
{
    public const STATUSES = ['pending', 'completed', 'failed', 'refunded'];

    protected $table = 'hold_agent_payments';

    protected $fillable = [
        'user_id',
        'task_id',
        'stripe_payment_id',
        'plan',
        'amount',
        'status',
        'credits_granted',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'credits_granted' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    public static function record(User $user, string $stripePaymentId, string $plan, int $amount, string $status, int $credits = 0, ?Task $task = null): Payment
    {
        return Payment::create([
            'user_id' => $user->id,
            'task_id' => $task?->id,
            'stripe_payment_id' => $stripePaymentId,
            'plan' => $plan,
            'amount' => $amount,
            'status' => $status,
            'credits_granted' => $credits,
        ]);
    }
}
