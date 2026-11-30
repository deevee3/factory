<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\GearIssue;

class Trip extends Model
{
    protected $table = 'lobster_trips';

    protected $fillable = [
        'user_id',
        'trip_date',
        'location',
        'weather',
        'catch_count',
        'gear_issue_type',
        'market_price',
        'notes',
        'outcome',
    ];

    protected function casts(): array
    {
        return [
            'trip_date' => 'date',
            'market_price' => 'float',
        ];
    }

    /**
     * Free accounts log 5 trips; paid accounts log the whole season.
     * Weather values used by the rule engine are 'clear' and 'rain_wind'.
     */
    public const FREE_TRIP_LIMIT = 5;

    public const WEATHERS = [
        'clear' => 'Clear',
        'rain_wind' => 'Rain/wind',
    ];

    public const GEAR_ISSUES = [
        '' => 'None',
        'trap_leak' => 'Trap leak',
        'bait_shortage' => 'Bait shortage',
        'rope_wear' => 'Rope wear',
        'hatch_blocked' => 'Hatch blocked',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function gearIssues()
    {
        return $this->hasMany(GearIssue::class, 'trip_id');
    }

    public function marketPrices()
    {
        return $this->hasMany(MarketPrice::class, 'trip_id');
    }

    public function recommendations()
    {
        return $this->hasMany(Recommendation::class, 'trip_id');
    }

    /**
     * The gear issue on this trip that is still open. A fixed gear issue no
     * longer drives the gear-first recommendation (PRD: "marking it fixed ...
     * removes it from future gear-first recommendations").
     */
    public function openGearIssue(): ?string
    {
        $issues = $this->gearIssues()->get();

        if ($issues->isEmpty()) {
            return $this->gear_issue_type ?: null;
        }

        $open = collect($issues)->filter(fn (GearIssue $issue): bool => $issue->fixed_at === null)->first();

        return $open?->issue_type;
    }

    /**
     * The market price the recommendations use: the trip's own price, or the
     * latest recorded price for the trip.
     */
    public function effectiveMarketPrice(): ?float
    {
        if ($this->market_price !== null) {
            return (float) $this->market_price;
        }

        return $this->marketPrices()->latest('recorded_at')->first()?->price_per_lb;
    }

    /**
     * Public sample trips (user_id null) seed the landing page recommendation.
     */
    public static function sampleTrips()
    {
        return static::whereNull('user_id')->orderBy('trip_date')->get();
    }

    public static function forUser(User $user)
    {
        return static::where('user_id', $user->id)->orderBy('trip_date', 'desc');
    }

    public function weatherLabel(): string
    {
        return self::WEATHERS[$this->weather] ?? ucfirst($this->weather);
    }

    public function gearIssueLabel(): string
    {
        return self::GEAR_ISSUES[$this->gear_issue_type] ?? ucfirst($this->gear_issue_type);
    }
}
