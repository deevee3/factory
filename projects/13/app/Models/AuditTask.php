<?php

namespace App\Models;

use App\Models\Rule;
use App\Services\AuditScoring;
use Illuminate\Database\Eloquent\Model;

class AuditTask extends Model
{
    protected $table = 'exit_ramp_audit_tasks';

    // The PRD data model gives these tables a created_at column only.
    const UPDATED_AT = null;

    protected $fillable = [
        'audit_id',
        'day',
        'task_text',
        'category',
        'pattern',
        'score',
    ];

    protected function casts(): array
    {
        return [
            'day' => 'integer',
            'score' => 'float',
        ];
    }

    /**
     * Store a task with the theater pattern its text matches (first matching
     * rule, by priority) and the score its category carries.
     */
    public static function createForAudit(Audit $audit, int $day, string $taskText, string $category): AuditTask
    {
        return self::create([
            'audit_id' => $audit->id,
            'day' => $day,
            'task_text' => $taskText,
            'category' => $category,
            'pattern' => Rule::match($taskText)?->pattern,
            'score' => AuditScoring::scoreFor($category),
        ]);
    }
}
