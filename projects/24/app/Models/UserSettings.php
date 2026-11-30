<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The app-level plan state for a user: plan, subscription status, and the
 * last draw. Written by the draw engine, the billing actions, and the
 * Stripe webhook listener.
 */
class UserSettings extends Model
{
    protected $table = 'serendipity_user_settings';

    protected $fillable = [
        'user_id',
        'plan',
        'subscription_status',
        'last_draw_at',
    ];

    protected function casts(): array
    {
        return [
            'last_draw_at' => 'datetime',
        ];
    }

    public function isPilot(): bool
    {
        return $this->plan === 'pilot' && $this->subscription_status === 'active';
    }
}
