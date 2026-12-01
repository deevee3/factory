<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BodyMap extends Model
{
    protected $table = 'app_31_body_maps';

    protected $fillable = ['body_type', 'phrase'];
}
