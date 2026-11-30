<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rating extends Model
{
    protected $table = 'recommender_ratings';

    protected $fillable = [
        'request_id',
        'user_id',
        'rating',
        'comment',
    ];

    public function request()
    {
        return $this->belongsTo(AskRequest::class, 'request_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
