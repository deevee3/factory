<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GearIssue extends Model
{
    protected $table = 'lobster_gear_issues';

    protected $fillable = [
        'trip_id',
        'issue_type',
        'severity',
        'fixed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'fixed_at' => 'datetime',
        ];
    }

    public function trip()
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }

    public function isOpen(): bool
    {
        return $this->fixed_at === null;
    }
}
