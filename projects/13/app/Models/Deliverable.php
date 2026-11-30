<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Deliverable extends Model
{
    protected $table = 'exit_ramp_deliverables';

    // The PRD data model gives these tables a created_at column only.
    const UPDATED_AT = null;

    protected $fillable = ['pattern', 'deliverable', 'skill', 'role'];

    public static function forPattern(?string $pattern): ?Deliverable
    {
        if (! $pattern) {
            return null;
        }

        return self::where('pattern', $pattern)->first();
    }
}
