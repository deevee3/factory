<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RenderPath extends Model
{
    protected $table = 'app_31_render_paths';

    protected $fillable = ['path_name', 'status', 'verified_at'];

    protected $casts = ['verified_at' => 'datetime'];
}
