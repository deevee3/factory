<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditSample extends Model
{
    protected $table = 'exit_ramp_audit_samples';

    // The PRD data model gives these tables a created_at column only.
    const UPDATED_AT = null;

    protected $fillable = ['day', 'task_text', 'category', 'pattern', 'score'];

    public static function ordered()
    {
        return self::orderBy('day')->get();
    }
}
