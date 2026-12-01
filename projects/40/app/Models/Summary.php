<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Summary extends Model
{
    protected $table = 'tether_summaries';

    // created_at has a database default; there is no updated_at column.
    public $timestamps = false;

    protected $fillable = [
        'couple_id',
        'type',
        'week_start',
        'week_end',
        'relationship_score',
        'stress_score',
        'mood_score',
        'conflict_score',
        'summary_text',
        'review_status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'week_end' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function isReviewed(): bool
    {
        return $this->review_status === 'reviewed';
    }
}
