<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CopyReviewFlag extends Model
{
    public $timestamps = false;

    protected $table = 'am_copy_review_flags';

    protected $fillable = [
        'page_id', 'field_name', 'banned_word', 'suggested_word', 'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];
}
