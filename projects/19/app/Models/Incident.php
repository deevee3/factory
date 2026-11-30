<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Incident extends Model
{
    protected $table = 'hookline_incidents';

    protected $fillable = [
        'deliverable_id',
        'user_id',
        'reviewer_id',
        'description',
        'severity',
        'status',
        'requested_fix',
        'reviewer_response',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function deliverable()
    {
        return $this->belongsTo(Deliverable::class, 'deliverable_id');
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function responses()
    {
        return $this->hasMany(IncidentResponse::class, 'incident_id')->orderBy('created_at');
    }
}
