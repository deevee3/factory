<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IncidentResponse extends Model
{
    protected $table = 'hookline_incident_responses';

    protected $fillable = [
        'incident_id',
        'reviewer_id',
        'response',
    ];

    public function incident()
    {
        return $this->belongsTo(Incident::class, 'incident_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(Reviewer::class, 'reviewer_id');
    }
}
