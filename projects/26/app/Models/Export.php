<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Export extends Model
{
    public $timestamps = false;

    protected $table = 'am_exports';

    protected $fillable = ['page_id', 'filename', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];
}
