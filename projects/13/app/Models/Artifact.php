<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Artifact extends Model
{
    protected $table = 'exit_ramp_artifacts';

    // The PRD data model gives these tables a created_at column only.
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'exit_plan_id',
        'title',
        'type',
        'description',
        'url',
        'status',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function exitPlan()
    {
        return $this->belongsTo(ExitPlan::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }
}
