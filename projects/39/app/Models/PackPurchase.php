<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackPurchase extends Model
{
    /**
     * Pack price in cents: the PRD's $19 one-time "Finish-a-book pack".
     */
    public const PACK_PRICE_CENTS = 1900;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REFUNDED = 'refunded';

    protected $table = 'attention_repair_pack_purchases';

    protected $fillable = [
        'user_id',
        'stripe_payment_intent_id',
        'amount_cents',
        'status',
        'purchased_at',
        'refunded_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'purchased_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }
}
