<?php

namespace App\Models;

use App\Services\HangoverRules;
use Illuminate\Database\Eloquent\Model;

class Loss extends Model
{
    protected $table = 'hangover_losses';

    protected $fillable = [
        'user_id',
        'loss_amount',
        'platform',
        'loss_time',
        'hours_spent',
        'hourly_value',
        'missed_opportunity',
        'emotion',
    ];

    protected function casts(): array
    {
        return [
            'loss_amount' => 'float',
            'loss_time' => 'datetime',
            'hours_spent' => 'float',
            'hourly_value' => 'float',
            'missed_opportunity' => 'float',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cooldownActions()
    {
        return $this->hasMany(CooldownAction::class, 'loss_id');
    }

    /**
     * hangover cost = loss amount + platform fee + hours spent x hourly value
     * + missed opportunity estimate.
     */
    public function cost(): float
    {
        return HangoverRules::cost($this);
    }

    public function recommendation(): string
    {
        return HangoverRules::recommendation($this, $this->user);
    }
}
