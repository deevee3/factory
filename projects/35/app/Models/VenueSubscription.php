<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VenueSubscription extends Model
{
    protected $table = 'tpf_subscriptions';

    protected $fillable = [
        'venue_id',
        'stripe_customer_id',
        'stripe_subscription_id',
        'plan',
        'status',
        'price_cents',
    ];

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class, 'venue_id');
    }

    public function featuredListings(): HasMany
    {
        return $this->hasMany(FeaturedListing::class, 'subscription_id');
    }

    /**
     * A venue keeps its featured badge while the subscription is active, or while
     * it is past_due inside the grace period stored in tpf_settings (PRD billing).
     */
    public function countsAsPaid(): bool
    {
        if ($this->status === 'active') {
            return true;
        }

        if ($this->status !== 'past_due' || ! $this->updated_at) {
            return false;
        }

        $graceDays = (int) AppSetting::value('billing_grace_days', config('thirdplace.grace_days'));

        return $this->updated_at->addDays($graceDays)->isFuture();
    }
}
