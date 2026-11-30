<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
    public $timestamps = false;

    protected $table = 'am_page_views';

    protected $fillable = ['page_id', 'viewed_at'];

    protected $casts = ['viewed_at' => 'datetime'];
}
