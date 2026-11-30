<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reviewer extends Model
{
    protected $table = 'hookline_reviewers';

    protected $fillable = [
        'user_id',
        'name',
        'role',
        'email',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function availability()
    {
        return $this->hasOne(ReviewerAvailability::class, 'reviewer_id');
    }

    public function assignments()
    {
        return $this->hasMany(ReviewerAssignment::class, 'reviewer_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    /**
     * Deliverables currently in this reviewer's queue: assigned and not yet
     * signed off.
     */
    public function queue()
    {
        return Deliverable::where('assigned_reviewer_id', $this->id)
            ->where('status', '!=', 'signed_off')
            ->orderBy('deadline')
            ->get();
    }

    /**
     * Reviews this reviewer has completed — the sign-off history.
     */
    public function signOffHistory()
    {
        return Review::where('reviewer_id', $this->id)
            ->orderBy('signed_at', 'desc')
            ->get();
    }
}
