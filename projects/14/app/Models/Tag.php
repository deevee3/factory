<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    protected $table = 'recommender_tags';

    public $timestamps = false;

    protected $fillable = [
        'name',
    ];
}
