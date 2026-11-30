<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $table = 'lobster_profiles';

    protected $fillable = [
        'user_id',
        'workos_user_id',
        'display_name',
        'email',
        'role',
        'co_op_name',
        'season_start',
        'season_end',
        'plan_status',
        'last_recommendation_run_at',
    ];

    protected function casts(): array
    {
        return [
            'season_start' => 'date',
            'season_end' => 'date',
            'last_recommendation_run_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Free: plan_status 'free'. Paid: 'paid'. 'grace' keeps paid features until
     * the billing period ends or the 7-day grace window after a failed charge
     * runs out (PRD: cancel and failed-payment rows in the Billing table).
     */
    public function isPaid(): bool
    {
        if ($this->plan_status === 'paid') {
            return true;
        }

        if ($this->plan_status !== 'grace') {
            return false;
        }

        $until = $this->paidUntil();

        return $until !== null && $until->gt(now());
    }

    /**
     * When grace ends: the Stripe period end recorded on the last billing event
     * if there is one, otherwise 7 days after that event.
     */
    public function paidUntil()
    {
        $event = BillingEvent::where('user_id', $this->user_id)
            ->where('status', '!=', 'active')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        if (! $event) {
            return null;
        }

        if ($event->next_charge_at) {
            return $event->next_charge_at;
        }

        // A failed charge keeps paid features for 7 days (PRD grace row); a
        // cancelled or expired subscription with no recorded period end is over.
        return $event->status === 'failed' ? $event->created_at?->addDays(7) : null;
    }

    /**
     * What the fisherman actually is right now: 'paid', 'grace' while the grace
     * window is still open, and 'free' once it has run out.
     */
    public function effectiveStatus(): string
    {
        if (! $this->isPaid()) {
            return 'free';
        }

        return $this->plan_status === 'paid' ? 'paid' : 'grace';
    }

    /**
     * Season dates default to the current calendar year when unset
     * (PRD edge case "No season dates").
     */
    public function seasonStart()
    {
        return $this->season_start ?? now()->startOfYear();
    }

    public function seasonEnd()
    {
        return $this->season_end ?? now()->endOfYear();
    }

    public function seasonLabel(): string
    {
        return 'Season '.$this->seasonStart()->year.'–'.$this->seasonEnd()->year;
    }
}
