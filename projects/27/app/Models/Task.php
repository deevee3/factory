<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * hold_agent_tasks — one job a user wants a human agent to take.
 *
 * status: draft, queued, in_progress, needs_user, completed, failed.
 */
class Task extends Model
{
    use HasFactory;

    public const STATUSES = ['draft', 'queued', 'in_progress', 'needs_user', 'completed', 'failed'];

    protected $table = 'hold_agent_tasks';

    // A new task always starts as a draft, matching the column default.
    protected $attributes = ['status' => 'draft'];

    protected $fillable = [
        'user_id',
        'title',
        'category',
        'provider',
        'phone_number',
        'account_number',
        'desired_outcome',
        'constraints',
        'notes',
        'status',
        'outcome',
        'next_steps',
        'needs_user',
        'needs_user_action',
        'assigned_agent_id',
    ];

    protected function casts(): array
    {
        return [
            'needs_user' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_agent_id');
    }

    public function transcripts(): HasMany
    {
        return $this->hasMany(Transcript::class, 'task_id')->orderBy('timestamp');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'task_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(TaskEvent::class, 'task_id')->orderBy('created_at', 'desc');
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    /**
     * The scenario this task matches: the scenario whose keywords appear most
     * often in the title, category, provider, and desired outcome. Used for
     * the expected hold time on the task detail page and the sample scenarios
     * on the landing page.
     */
    public function scenario(): ?Scenario
    {
        $haystack = strtolower($this->title.' '.$this->category.' '.$this->provider.' '.$this->desired_outcome);

        $best = null;
        $bestScore = 0;

        foreach (Scenario::all() as $scenario) {
            $score = 0;

            foreach ($scenario->keywordList() as $keyword) {
                if ($keyword !== '' && str_contains($haystack, $keyword)) {
                    $score++;
                }
            }

            if ($score > $bestScore) {
                $best = $scenario;
                $bestScore = $score;
            }
        }

        return $bestScore > 0 ? $best : null;
    }

    /**
     * Alerts derived from the stored rules against the stored transcript
     * lines. Every rule row the admin edits changes what shows here — there
     * is no hardcoded scenario text.
     *
     * @return array<int, array{keyword: string, scenario: string, message: string, action: string}>
     */
    public function alerts(): array
    {
        $lines = $this->transcripts->pluck('line')->join(' ');
        $alerts = [];

        foreach (Rule::all() as $rule) {
            if ($rule->alert_rule === 'none' || $rule->keyword === '') {
                continue;
            }

            if (! str_contains(strtolower($lines), strtolower($rule->keyword))) {
                continue;
            }

            $message = $rule->needs_user
                ? 'What we need from you: '.$rule->needs_user
                : 'What happened: '.$rule->outcome;

            $alerts[] = [
                'keyword' => $rule->keyword,
                'scenario' => $rule->scenario ?? 'General',
                'message' => $message,
                'action' => $rule->alert_rule === 'approve_reject' ? 'approve_reject' : 'alert',
            ];
        }

        return $alerts;
    }

    /**
     * True when a stored rule matched the transcript and asked for an
     * approve/reject decision — the task detail then shows the buttons.
     */
    public function offerAwaitingDecision(): bool
    {
        foreach ($this->alerts() as $alert) {
            if ($alert['action'] === 'approve_reject') {
                return true;
            }
        }

        return false;
    }

    public function expectedHoldSeconds(): ?int
    {
        $scenario = $this->scenario();

        if ($scenario) {
            return $scenario->hold_seconds;
        }

        foreach (Rule::all() as $rule) {
            if ($rule->keyword !== ''
                && str_contains(strtolower($this->title.' '.$this->category), strtolower($rule->keyword))) {
                return $rule->hold_seconds;
            }
        }

        return null;
    }

    /**
     * Queue the user's first ready draft task: it needs a provider phone
     * number and at least one credit. Used by the "Submit for review" button
     * and by the Stripe webhook once a payment grants credits.
     */
    public static function queueFirstReadyTask(User $user): ?Task
    {
        if (! $user->hasCredits()) {
            return null;
        }

        $task = Task::where('user_id', $user->id)
            ->where('status', 'draft')
            ->where('phone_number', '!=', '')
            ->orderBy('id')
            ->first();

        if (! $task) {
            return null;
        }

        return $task->submit($user);
    }

    /**
     * Move a draft task to the queue: one credit is consumed and a staff
     * agent is assigned (or the task waits for the desk to claim it).
     */
    public function submit(User $user): ?Task
    {
        if ($this->status !== 'draft') {
            return null;
        }

        if (trim($this->phone_number) === '') {
            return null;
        }

        if (! $user->hasCredits()) {
            return null;
        }

        $agent = User::wherein('role', ['agent', 'admin'])
            ->where('id', '!=', $user->id)
            ->orderBy('id')
            ->first();

        $user->update(['credits' => $user->credits - 1]);

        $this->update([
            'status' => 'queued',
            'assigned_agent_id' => $agent?->id,
        ]);

        TaskEvent::record($this, $user, 'status',
            'Task queued.'.($agent ? ' Assigned to '.$agent->name.'.' : ' Waiting for an agent to claim it at the desk.')
        );

        return $this;
    }
}
