<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanState extends Model
{
    protected $table = 'app32_plan_states';

    protected $fillable = [
        'user_id',
        'plan',
        'status',
        'stripe_subscription_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isPilot(): bool
    {
        return $this->status === 'active' && $this->plan === 'Pilot';
    }
}
