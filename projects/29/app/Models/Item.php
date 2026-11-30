<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    protected $table = 'local_only_items';

    protected $fillable = [
        'neighborhood_id',
        'name',
        'location',
        'why_only_works_here',
        'is_featured',
        'featured_story',
        'featured_until',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'featured_until' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class, 'neighborhood_id');
    }

    public function saves()
    {
        return $this->hasMany(Save::class, 'item_id');
    }

    public function featuredListings()
    {
        return $this->hasMany(FeaturedListing::class, 'item_id');
    }

    public function review()
    {
        return $this->hasOne(SubmissionReview::class, 'item_id');
    }

    /**
     * Featured status comes from the Stripe-backed listing, not from a label
     * written in a template: a listing counts while its subscription is
     * active, or while a cancellation is still running out the current
     * billing period.
     */
    public function liveFeaturedListings()
    {
        return $this->featuredListings()
            ->where('status', 'active')
            ->orWhere('status', 'cancelled_at_period_end');
    }

    public function isFeatured(): bool
    {
        return $this->liveFeaturedListings()->exists();
    }

    /**
     * The name, location and "why it only works here" text the local-only
     * rule is checked against.
     */
    public function ruleText(): string
    {
        return strtolower($this->name.' '.$this->location.' '.$this->why_only_works_here);
    }

    /**
     * Plain Google Maps search link for the item's location — the documented
     * Maps URL shape (api=1&query=...), not a hard-coded destination.
     */
    public function mapsUrl(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.urlencode($this->location);
    }
}
