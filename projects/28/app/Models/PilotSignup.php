<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PilotSignup extends Model
{
    protected $table = 'ownpack_pilot_signups';

    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'buyer_name',
        'buyer_email',
        'amount_cents',
        'status',
        'stripe_payment_intent_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * A pilot signup stays pending until Stripe reports the $49 charge as
     * paid. Keyed on the buyer email, so one buyer has one pilot record.
     */
    public static function record(?int $userId, string $buyerName, string $buyerEmail, int $amountCents, ?string $paymentIntentId, string $status): PilotSignup
    {
        // One row per buyer: the sign-up is recorded as pending when the buyer
        // starts checkout, and moves forward to paid when Stripe reports the
        // charge. A replayed webhook cannot move a paid row backwards.
        $signup = static::firstOrCreate(
            ['buyer_email' => $buyerEmail],
            [
                'user_id' => $userId,
                'buyer_name' => $buyerName,
                'amount_cents' => $amountCents,
                'status' => 'pending',
                'stripe_payment_intent_id' => $paymentIntentId,
            ]
        );

        if ($userId !== null) {
            $signup->user_id = $userId;
        }

        if ($paymentIntentId !== null) {
            $signup->stripe_payment_intent_id = $paymentIntentId;
        }

        $progress = ['pending' => 0, 'paid' => 1, 'refunded' => 2];

        if (($progress[$status] ?? 0) >= ($progress[$signup->status] ?? 0)) {
            $signup->status = $status;
        }

        $signup->save();

        return $signup;
    }
}
