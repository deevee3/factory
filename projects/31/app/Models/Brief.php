<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Brief extends Model
{
    protected $table = 'app_31_briefs';

    protected $fillable = [
        'pack_id',
        'variation_number',
        'hook',
        'body',
        'cta',
        'format',
        'preview_label',
    ];

    protected $casts = ['variation_number' => 'integer'];
}
