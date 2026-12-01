<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VariationRule extends Model
{
    protected $table = 'app_31_variation_rules';

    protected $fillable = [
        'variation_number',
        'hook_rule',
        'body_rule',
        'cta_rule',
        'preview_label',
    ];

    protected $casts = ['variation_number' => 'integer'];
}
