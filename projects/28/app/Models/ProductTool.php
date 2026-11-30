<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductTool extends Model
{
    protected $table = 'ownpack_product_tools';

    // The PRD schema for this table has no created_at/updated_at columns.
    public $timestamps = false;

    protected $fillable = ['product_id', 'tool_name', 'sort_order'];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
