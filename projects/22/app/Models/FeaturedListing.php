<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class FeaturedListing extends Model
{
    protected $table = 'app22_featured_listings';

    protected $fillable = [
        'business_name',
        'neighborhood',
        'action_text',
        'proof_type',
        'nearby_place',
        'promo_code',
        'start_date',
        'end_date',
        'stripe_subscription_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * Listings that are paid-for and inside their featured week.
     * "Active" means both the status and the dates are valid.
     */
    public function scopeActiveNow($query)
    {
        $today = now()->toDateString();

        return $query->where('status', 'active')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->datesAreValid();
    }

    /**
     * The featured week is valid: today falls between start_date and
     * end_date. A paid listing becomes active only while these dates hold.
     */
    public function datesAreValid(): bool
    {
        $today = now()->toDateString();

        return $this->start_date->toDateString() <= $today
            && $this->end_date->toDateString() >= $today;
    }
}
