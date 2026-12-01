<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VenueRequest extends Model
{
    protected $table = 'tpf_venue_requests';

    protected $fillable = ['venue_name', 'email', 'place_id', 'status'];
}
