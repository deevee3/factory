<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpendRequest extends Model
{
    protected $table = 'spendgate_requests';

    protected $casts = [
        'amount' => 'float',
        'approved_amount' => 'float',
        'score' => 'integer',
    ];

    protected $fillable = [
        'team_id',
        'card_id',
        'amount',
        'merchant',
        'merchant_category',
        'purpose',
        'context',
        'decision',
        'score',
        'approved_amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'approved_amount' => 'float',
            'score' => 'integer',
        ];
    }

    public function receipt()
    {
        return $this->hasOne(Receipt::class, 'request_id');
    }

    public function flags()
    {
        return $this->hasMany(FraudFlag::class, 'request_id');
    }

    /**
     * Requests for this team in the current calendar month — the window the
     * plan limits are checked against.
     */
    public static function forTeamThisMonth(Team $team)
    {
        return $team->requests()->where('created_at', '>=', now()->startOfMonth());
    }
}
