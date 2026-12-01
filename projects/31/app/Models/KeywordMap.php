<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KeywordMap extends Model
{
    protected $table = 'app_31_keyword_maps';

    protected $fillable = ['hook_type', 'phrase'];
}
