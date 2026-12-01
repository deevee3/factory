<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PilotSignup extends Model
{
    protected $table = 'app_31_pilot_signups';

    protected $fillable = ['user_id', 'brand_name', 'price', 'status', 'signed_at'];

    protected $casts = ['price' => 'float', 'signed_at' => 'datetime'];
}
