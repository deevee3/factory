<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Curator extends Model
{
    protected $table = 'recommender_curators';

    protected $fillable = [
        'user_id',
        'role',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
