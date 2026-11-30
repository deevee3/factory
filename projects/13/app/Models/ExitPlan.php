<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExitPlan extends Model
{
    protected $table = 'exit_ramp_exit_plans';

    // The PRD data model gives these tables a created_at column only.
    const UPDATED_AT = null;

    protected $fillable = [
        'audit_id',
        'user_id',
        'deliverable',
        'skill',
        'role',
        'summary',
        'status',
        'unlocked_at',
    ];

    protected function casts(): array
    {
        return [
            'unlocked_at' => 'datetime',
        ];
    }

    public function audit()
    {
        return $this->belongsTo(Audit::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function artifacts()
    {
        return $this->hasMany(Artifact::class);
    }

    public static function latestForUser(User $user): ?ExitPlan
    {
        return self::where('user_id', $user->id)->orderBy('created_at', 'desc')->first();
    }

    /**
     * Build a plan draft from a scored audit: the top theater pattern maps to
     * the deliverable, skill, and role from exit_ramp_deliverables.
     */
    public static function fromAudit(Audit $audit, User $user): ExitPlan
    {
        $audit->score();

        $pattern = $audit->topPatterns()[0] ?? null;
        $deliverable = Deliverable::forPattern($pattern);

        $plan = self::create([
            'audit_id' => $audit->id,
            'user_id' => $user->id,
            'deliverable' => $deliverable?->deliverable,
            'skill' => $deliverable?->skill,
            'role' => $deliverable?->role,
            'status' => 'draft',
        ]);

        $plan->update(['summary' => $plan->buildSummary()]);

        return $plan;
    }

    /**
     * One concrete next step per theater pattern found in the audit.
     */
    public function nextActions(): array
    {
        $actions = [];

        foreach ($this->audit->topPatterns() as $pattern) {
            $mapping = Deliverable::forPattern($pattern);

            $actions[] = $mapping
                ? 'Stop '.$pattern.': produce '.$mapping->deliverable.' instead.'
                : 'Stop '.$pattern.': write down what the work was supposed to produce.';
        }

        if ($this->deliverable) {
            $actions[] = 'Ship the '.$this->deliverable.' and show it to your manager or a recruiter.';
        }

        return $actions;
    }

    /**
     * The copyable summary the Exit plan page exports.
     */
    public function buildSummary(): string
    {
        $patterns = $this->audit->topPatterns();

        $lines = [
            'EXIT RAMP PLAN — '.config('theme.name'),
            'Week starting '.($this->audit->week_start ? $this->audit->week_start->format('Y-m-d') : 'this week'),
            'Fake-work score: '.$this->audit->fake_work_score.'%',
            'Top theater patterns: '.($patterns ? implode(', ', $patterns) : 'none found'),
            'Replace with: '.($this->deliverable ?? 'not mapped — pick the deliverable that matches your pattern'),
            'Skill to learn: '.($this->skill ?? 'not mapped'),
            'Role to target: '.($this->role ?? 'not mapped'),
            '',
            'Next actions:',
        ];

        foreach ($this->nextActions() as $action) {
            $lines[] = '- '.$action;
        }

        return implode("\n", $lines);
    }

    public function unlock(): void
    {
        $this->update([
            'status' => 'unlocked',
            'unlocked_at' => now(),
        ]);

        $this->update(['summary' => $this->buildSummary()]);
    }

    public function isUnlocked(): bool
    {
        return $this->status === 'unlocked';
    }
}
