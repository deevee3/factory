<?php

namespace App\Models;

use App\Services\AuditScoring;
use Illuminate\Database\Eloquent\Model;

class Audit extends Model
{
    protected $table = 'exit_ramp_audits';

    protected $fillable = [
        'user_id',
        'week_start',
        'status',
        'fake_work_score',
        'top_patterns_json',
    ];

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'fake_work_score' => 'float',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tasks()
    {
        return $this->hasMany(AuditTask::class)->orderBy('day');
    }

    public function exitPlans()
    {
        return $this->hasMany(ExitPlan::class);
    }

    public static function latestForUser(User $user): ?Audit
    {
        return self::where('user_id', $user->id)->orderBy('created_at', 'desc')->first();
    }

    public function topPatterns(): array
    {
        return json_decode($this->top_patterns_json ?? '[]', true) ?: [];
    }

    /**
     * Compute the fake-work score and the top theater patterns, then store
     * them on the audit row (the PRD's "Save audit").
     */
    public function score(): Audit
    {
        $tasks = $this->tasks;

        $this->update([
            'status' => 'scored',
            'fake_work_score' => AuditScoring::fakeWorkScore($tasks),
            'top_patterns_json' => json_encode(AuditScoring::topPatterns($tasks)),
        ]);

        return $this;
    }

    /**
     * Turn a scored audit into an exit plan draft.
     */}
