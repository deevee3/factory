<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlaceRule extends Model
{
    protected $table = 'tpf_place_rules';

    protected $fillable = ['keyword', 'filter_type', 'filter_value'];
}
