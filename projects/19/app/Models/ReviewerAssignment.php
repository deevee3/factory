<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReviewerAssignment extends Model
{
    protected $table = 'hookline_reviewer_assignments';

    protected $fillable = [
        'deliverable_id',
        'reviewer_id',
        'assigned_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
        ];
    }

    public function deliverable()
    {
        return $this->belongsTo(Deliverable::class, 'deliverable_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(Reviewer::class, 'reviewer_id');
    }
}
