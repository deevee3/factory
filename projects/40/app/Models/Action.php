<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Action extends Model
{
    protected $table = 'tether_actions';

    // created_at has a database default; there is no updated_at column.
    public $timestamps = false;

    protected $fillable = [
        'couple_id',
        'rule_id',
        'action_type',
        'action_text',
        'due_date',
        'status',
        'completed_at',
        'reflection',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }
}
