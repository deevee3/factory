<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    protected $table = 'local_only_businesses';

    protected $fillable = ['user_id', 'name', 'contact_email', 'status'];

    public function casts(): array
    {
        return ['created_at' => 'datetime', 'updated_at' => 'datetime'];
    }

    public function featuredListings()
    {
        return $this->hasMany(FeaturedListing::class, 'business_id');
    }
}
