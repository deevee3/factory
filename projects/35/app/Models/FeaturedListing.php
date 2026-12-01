<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeaturedListing extends Model
{
    protected $table = 'tpf_featured_listings';

    protected $fillable = [
        'place_id',
        'venue_id',
        'subscription_id',
        'weekly_line',
        'starts_at',
        'ends_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class, 'place_id');
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class, 'venue_id');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(VenueSubscription::class, 'subscription_id');
    }

    /**
     * Featured only while the listing is active AND its subscription still counts
     * as paid (PRD: featured badge rule).
     */
    public function isPaid(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }

        $subscription = $this->subscription;

        return $subscription !== null && $subscription->countsAsPaid();
    }
}
