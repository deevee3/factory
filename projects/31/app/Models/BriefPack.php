<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BriefPack extends Model
{
    protected $table = 'app_31_brief_packs';

    protected $fillable = [
        'user_id',
        'product_id',
        'winner_id',
        'week_start',
        'target_count',
        'status',
    ];

    protected $casts = ['week_start' => 'date', 'target_count' => 'integer'];

    public function briefs()
    {
        return $this->hasMany(Brief::class, 'pack_id')->orderBy('variation_number');
    }

    public function exports()
    {
        return $this->hasMany(Export::class, 'pack_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function winner()
    {
        return $this->belongsTo(AdCreative::class, 'winner_id');
    }
}
