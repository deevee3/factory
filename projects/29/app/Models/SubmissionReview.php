<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubmissionReview extends Model
{
    protected $table = 'local_only_submission_reviews';

    protected $fillable = ['item_id', 'user_id', 'reviewer_status'];

    public function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }
}
