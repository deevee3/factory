<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venue extends Model
{
    protected $table = 'tpf_venues';

    protected $fillable = ['name', 'email', 'host_user_id', 'place_id'];

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class, 'place_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(VenueSubscription::class, 'venue_id');
    }

    /**
     * The venue's current subscription: an active one first, then one still
     * inside the past_due grace period.
     */
    public function currentSubscription(): ?VenueSubscription
    {
        $active = $this->subscriptions()
            ->where('status', 'active')
            ->latest('updated_at')
            ->first();

        if ($active) {
            return $active;
        }

        return $this->subscriptions()
            ->where('status', 'past_due')
            ->latest('updated_at')
            ->first();
    }
}
