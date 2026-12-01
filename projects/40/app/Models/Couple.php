<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Couple extends Model
{
    protected $table = 'tether_couples';

    protected $fillable = [
        'user_id',
        'partner_a_name',
        'partner_b_name',
        'timezone',
        'reminder_time',
    ];

    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class, 'couple_id')->orderBy('day');
    }

    public function conflicts(): HasMany
    {
        return $this->hasMany(Conflict::class, 'couple_id')->orderBy('created_at');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(Action::class, 'couple_id')->orderBy('created_at', 'desc');
    }

    public function summaries(): HasMany
    {
        return $this->hasMany(Summary::class, 'couple_id')->orderBy('week_start', 'desc');
    }

    public function seedCheckIns(): HasMany
    {
        return $this->hasMany(SeedCheckIn::class, 'couple_id')->orderBy('day');
    }

    /**
     * The check-in submitted by one partner on a given day, or null.
     */
    public function checkInOn(string $partner, string $day): ?CheckIn
    {
        return $this->checkIns()
            ->where('partner', $partner)
            ->where('day', $day)
            ->first();
    }
}
