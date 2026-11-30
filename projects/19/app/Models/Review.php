<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $table = 'hookline_reviews';

    protected $fillable = [
        'deliverable_id',
        'reviewer_id',
        'status',
        'liability_statement',
        'signed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'signed_at' => 'datetime',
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
