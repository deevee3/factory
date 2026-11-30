<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{
    protected $table = 'lobster_rules';

    protected $fillable = [
        'weather_condition',
        'catch_min',
        'catch_max',
        'gear_issue_condition',
        'market_price_min',
        'market_price_max',
        'recommendation_text',
        'risk_warning',
        'estimated_savings',
        'priority',
    ];

    /**
     * Does this stored rule fire for this trip?
     *
     * A null condition means "no constraint". gear_issue_condition 'none' means
     * the rule only applies when the trip has no open gear issue. A trip with no
     * market price skips every rule that has a price constraint (PRD edge case
     * "Missing market price").
     */
    /**
     * Human-readable bands for the landing page rule table.
     */
    public function weatherLabel(): string
    {
        return $this->weather_condition === null
            ? 'Any'
            : (Trip::WEATHERS[$this->weather_condition] ?? ucfirst($this->weather_condition));
    }

    public function gearLabel(): string
    {
        if ($this->gear_issue_condition === null) {
            return 'Any';
        }

        if ($this->gear_issue_condition === 'none') {
            return 'None';
        }

        return Trip::GEAR_ISSUES[$this->gear_issue_condition] ?? ucfirst($this->gear_issue_condition);
    }

    public function catchBand(): string
    {
        if ($this->catch_min !== null && $this->catch_max !== null) {
            return $this->catch_min.'–'.$this->catch_max;
        }

        if ($this->catch_min !== null) {
            return $this->catch_min.'+';
        }

        if ($this->catch_max !== null) {
            return $this->catch_max.' or less';
        }

        return 'Any';
    }

    public function priceBand(): string
    {
        if ($this->market_price_min !== null) {
            return '$'.number_format((float) $this->market_price_min, 0).'/lb or higher';
        }

        if ($this->market_price_max !== null) {
            return '$'.number_format((float) $this->market_price_max, 0).'/lb or lower';
        }

        return 'Any';
    }

    public function matches(Trip $trip): bool
    {
        if ($this->weather_condition !== null && $this->weather_condition !== $trip->weather) {
            return false;
        }

        if ($this->catch_min !== null && $trip->catch_count < $this->catch_min) {
            return false;
        }

        if ($this->catch_max !== null && $trip->catch_count > $this->catch_max) {
            return false;
        }

        $gear = $trip->openGearIssue();

        if ($this->gear_issue_condition === 'none' && $gear !== null) {
            return false;
        }

        if ($this->gear_issue_condition !== null
            && $this->gear_issue_condition !== 'none'
            && $gear !== $this->gear_issue_condition) {
            return false;
        }

        $price = $trip->effectiveMarketPrice();

        if (($this->market_price_min !== null || $this->market_price_max !== null) && $price === null) {
            return false;
        }

        if ($this->market_price_min !== null && $price < $this->market_price_min) {
            return false;
        }

        if ($this->market_price_max !== null && $price > $this->market_price_max) {
            return false;
        }

        return true;
    }
}
