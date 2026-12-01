<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanLimit extends Model
{
    protected $table = 'app_31_plan_limits';

    protected $fillable = ['plan', 'max_variations', 'max_ad_accounts', 'max_weekly_packs'];

    protected $casts = [
        'max_variations' => 'integer',
        'max_ad_accounts' => 'integer',
        'max_weekly_packs' => 'integer',
    ];

    /**
     * Entitlements for a plan. Free is the fallback when a plan row is missing.
     */
    public static function forPlan(string $plan): PlanLimit
    {
        return static::where('plan', $plan)->first()
            ?? static::where('plan', 'free')->first()
            ?? new static([
                'plan' => 'free',
                'max_variations' => 5,
                'max_ad_accounts' => 1,
                'max_weekly_packs' => 1,
            ]);
    }
}
