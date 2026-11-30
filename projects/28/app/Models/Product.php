<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'ownpack_products';

    protected $fillable = [
        'name',
        'slug',
        'kind',
        'price_cents',
        'description',
        'system_requirements',
        'installer_file_path',
        'license_type',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function tools()
    {
        return $this->hasMany(ProductTool::class, 'product_id')->orderBy('sort_order');
    }

    public function stripeMappings()
    {
        return $this->hasMany(StripeProduct::class, 'app_product_id');
    }

    public function licenses()
    {
        return $this->hasMany(License::class, 'product_id');
    }

    /**
     * Published products only — the catalog and landing pages never show
     * drafts or unpublished entries.
     */
    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    public function priceFormatted(): string
    {
        return '$'.number_format($this->price_cents / 100, 2);
    }

    /**
     * The Stripe Price ID for this product: the per-app mapping stored in
     * ownpack_stripe_products first, then the app's own env price.
     */
    public function stripePriceId(): ?string
    {
        $mapped = $this->stripeMappings()->first();

        if ($mapped && $mapped->stripe_price_id) {
            return $mapped->stripe_price_id;
        }

        return $this->kind === 'pilot'
            ? config('ownpack.stripe_price_pilot')
            : config('ownpack.stripe_price_starter_pack');
    }
}
