<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeedPage extends Model
{
    public $timestamps = false;

    protected $table = 'am_seed_pages';

    protected $fillable = ['title', 'offer', 'audience', 'why', 'proof', 'cta', 'contact'];
}
