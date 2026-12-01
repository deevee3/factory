<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Place extends Model
{
    protected $table = 'tpf_places';

    protected $fillable = [
        'name',
        'type',
        'cost',
        'time',
        'distance_miles',
        'recurring',
        'neighborhood',
        'description',
        'featured',
        'weekly_line',
    ];

    protected function casts(): array
    {
        return [
            'distance_miles' => 'float',
            'featured' => 'boolean',
        ];
    }

    public function rsvps(): HasMany
    {
        return $this->hasMany(Rsvp::class, 'place_id');
    }

    public function featuredListings(): HasMany
    {
        return $this->hasMany(FeaturedListing::class, 'place_id');
    }

    public function venues(): HasMany
    {
        return $this->hasMany(Venue::class, 'place_id');
    }

    /**
     * Live join count: tpf_rsvps rows with status 'joined' (PRD join counter rule).
     */
    public function joinCount(): int
    {
        return $this->rsvps()->where('status', 'joined')->count();
    }

    /**
     * The featured badge shows only when an active featured listing is backed by
     * a paid subscription (PRD: featured listing rule).
     */
    public function activeFeaturedListing(): ?FeaturedListing
    {
        foreach ($this->featuredListings()->where('status', 'active')->get() as $listing) {
            if ($listing->isPaid()) {
                return $listing;
            }
        }

        return null;
    }

    public function isFeatured(): bool
    {
        return $this->featured && $this->activeFeaturedListing() !== null;
    }

    public function weeklyLine(): ?string
    {
        $listing = $this->activeFeaturedListing();

        return $listing ? $listing->weekly_line : null;
    }

    /**
     * Apply one tpf_place_rules row to the listing query (PRD: filter keyword map).
     */
    public static function filteredBy(PlaceRule $rule): Builder
    {
        $query = self::query();
        $value = trim($rule->filter_value);
        $column = $rule->filter_type;

        if (! in_array($column, ['cost', 'recurring', 'type', 'distance_miles'], true)) {
            return $query;
        }

        if ($column === 'distance_miles') {
            // Stored as an operator plus a number, e.g. "<= 2.0".
            preg_match('/^(<=|>=|<|>|=)?\s*([0-9.]+)$/', $value, $matches);

            return $query->where(
                'distance_miles',
                $matches[1] ?? '<=',
                (float) ($matches[2] ?? 0)
            );
        }

        if ($column === 'type') {
            return $query->whereIn('type', array_map('trim', explode(',', $value)));
        }

        return $query->whereRaw(
            'LOWER('.$column.') = ?',
            [strtolower($value)]
        );
    }
}
