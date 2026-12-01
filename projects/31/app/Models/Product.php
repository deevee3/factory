<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'app_31_products';

    protected $fillable = ['user_id', 'name', 'price', 'status'];

    protected $casts = ['price' => 'float'];

    /**
     * Products this user can build packs for: their own plus the seeded
     * default product.
     */
    public static function availableFor(User $user)
    {
        return static::where('user_id', $user->id)->orWhereNull('user_id')->orderBy('id');
    }
}
