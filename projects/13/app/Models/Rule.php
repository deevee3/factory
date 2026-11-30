<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{
    protected $table = 'exit_ramp_rules';

    // The PRD data model gives these tables a created_at column only.
    const UPDATED_AT = null;

    protected $fillable = ['keyword', 'pattern', 'priority'];

    public static function ordered()
    {
        return self::orderBy('priority')->get();
    }

    /**
     * The first rule (by priority) whose keyword appears in the task text.
     * A task that matches several keywords takes the first matching row,
     * exactly as the PRD's pattern table specifies.
     */
    public static function match(string $taskText): ?Rule
    {
        foreach (self::ordered() as $rule) {
            if (stripos($taskText, $rule->keyword) !== false) {
                return $rule;
            }
        }

        return null;
    }
}
