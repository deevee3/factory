<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeaturedListing extends Model
{
    protected $table = 'local_only_featured_listings';

    protected $fillable = [
        'item_id',
        'business_id',
        'stripe_subscription_id',
        'status',
        'featured_story',
        'featured_until',
    ];

    public function casts(): array
    {
        return [
            'featured_until' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function business()
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    /**
     * A listing is on the page while Stripe says it is paid, or while a
     * cancellation is still running out the current billing period.
     */
    public function isLive(): bool
    {
        return in_array($this->status, ['active', 'cancelled_at_period_end'], true);
    }
}
