<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillingRecord extends Model
{
    // The PRD table has created_at only.
    public $timestamps = false;

    protected $table = 'den_rooms_billing';

    protected $fillable = [
        'room_id',
        'stripe_subscription_id',
        'plan',
        'status',
        'next_due_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'next_due_at' => 'datetime',
        ];
    }

    public function room()
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    /**
     * Statuses written by the app: 'pending' (checkout started, Stripe has not
     * confirmed yet), 'active', 'past_due', 'cancelled'.
     */
    public const STATUSES = ['pending', 'active', 'past_due', 'cancelled'];
}
