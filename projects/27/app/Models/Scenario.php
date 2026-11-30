<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * hold_agent_scenarios — the canned scenarios seeded by the migration and
 * editable in the rule editor. keywords is a comma-separated list.
 */
class Scenario extends Model
{
    public $timestamps = false;

    protected $table = 'hold_agent_scenarios';

    protected $fillable = [
        'name',
        'keywords',
        'hold_seconds',
        'outcome',
        'needs_user',
        'transcript_seed',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'hold_seconds' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function keywordList(): array
    {
        return array_map('trim', explode(',', (string) $this->keywords));
    }

    /**
     * The sample transcript lines from the seed, as an array.
     *
     * @return array<int, string>
     */
    public function transcriptSeedLines(): array
    {
        return array_map('trim', explode(';', (string) $this->transcript_seed));
    }
}
