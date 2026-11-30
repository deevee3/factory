<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Audit extends Model
{
    protected $table = 'warmsignal_audits';

    protected $fillable = ['user_id', 'name', 'status'];

    public function tasks(): HasMany
    {
        // Ordered by id so "the most recent task" is deterministic even when
        // two tasks are added in the same second.
        return $this->hasMany(SampleTask::class, 'audit_id')->latest('id');
    }

    public function rules(): HasMany
    {
        return $this->hasMany(Rule::class, 'audit_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(Detail::class, 'audit_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(AssistantResponse::class, 'audit_id')->latest('id');
    }

    public function forgets(): HasMany
    {
        return $this->hasMany(ForgetEvent::class, 'audit_id')->latest('forgotten_at');
    }

    public function events(): HasMany
    {
        return $this->hasMany(AuditEvent::class, 'audit_id')->latest('id');
    }

    public function pilotStatus(): HasOne
    {
        return $this->hasOne(PilotStatus::class, 'audit_id');
    }

    public function exports(): HasMany
    {
        return $this->hasMany(Export::class, 'audit_id')->latest('id');
    }

    /**
     * The task the assistant previews against: the most recently added one.
     */
    public function latestTask(): ?SampleTask
    {
        return $this->hasMany(SampleTask::class, 'audit_id')->orderBy('id', 'desc')->first();
    }

    /**
     * The rule that applies to a task: its keyword must appear in the task text
     * and its detail must still be active. Rule-based on purpose — there is no
     * model and no hidden personalisation here.
     */
    public function matchedRule(?SampleTask $task): ?Rule
    {
        if (! $task) {
            return null;
        }

        foreach ($this->rules as $rule) {
            if (trim($rule->keyword) === '') {
                continue;
            }

            if (stripos($task->task_text, $rule->keyword) !== false
                && $rule->details()->where('active', true)->exists()) {
                return $rule;
            }
        }

        return null;
    }

    /**
     * The audit trail: Ask/Why/Forget events plus the housekeeping events
     * (audit created, task added, rule added/edited/deleted, report exported,
     * pilot recorded). Newest first — the dashboard and the history page both
     * read this. Ask/Why/Forget are recorded in warmsignal_audit_events as
     * well as in warmsignal_responses, so the trail reads only the events.
     */
    public function trail(): array
    {
        return array_map(fn (AuditEvent $event) => [
            'at' => $event->created_at,
            'type' => $event->event_type,
            'text' => $event->payload['text'] ?? $event->event_type,
            'detail' => $event->payload['detail'] ?? null,
        ], $this->events->all());
    }
}
