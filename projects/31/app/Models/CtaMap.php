<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CtaMap extends Model
{
    protected $table = 'app_31_cta_maps';

    protected $fillable = ['cta_type', 'phrase'];
}
