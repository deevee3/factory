<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recommendation extends Model
{
    protected $table = 'lobster_recommendations';

    protected $fillable = [
        'trip_id',
        'rule_id',
        'recommendation_text',
        'risk_warning',
        'estimated_savings',
        'shown_on_dashboard',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'shown_on_dashboard' => 'boolean',
        ];
    }

    public function trip()
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }

    public function rule()
    {
        return $this->belongsTo(Rule::class, 'rule_id');
    }

    /**
     * Recommendations for the signed-in user's season, newest first.
     */
    public static function forUser(User $user)
    {
        return static::whereHas('trip', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })->latest('created_at');
    }

    /**
     * The season's top 3: the gear call first, then "sell today", then the
     * weather call, then anything else by rule priority.
     */
    public static function topForUser(User $user)
    {
        return static::forUser($user)->where('shown_on_dashboard', true)->take(3)->get();
    }
}
