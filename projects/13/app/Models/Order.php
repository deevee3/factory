<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $table = 'exit_ramp_orders';

    // The PRD data model gives these tables a created_at column only.
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'stripe_order_id',
        'plan',
        'amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public static function latestFor(User $user, string $plan): ?Order
    {
        return self::where('user_id', $user->id)->where('plan', $plan)->orderBy('created_at', 'desc')->first();
    }

    public static function paidFor(User $user, string $plan): ?Order
    {
        return self::where('user_id', $user->id)
            ->where('plan', $plan)
            ->where('status', 'paid')
            ->orderBy('created_at', 'desc')
            ->first();
    }
}
