<?php

namespace App\Services;

use App\Models\Action;
use App\Models\ActionEffect;
use App\Models\AuditEvent;
use App\Models\Team;
use App\Models\User;

/*
 * The action lifecycle: create, execute, undo, block, delete — every change
 * writes an append-only audit row. Controllers call this; nothing else writes
 * the action state.
 */
class ActionTrail
{
    public function __construct(private UndoRules $rules)
    {
    }

    /**
     * Record an action for a team. Reversibility is resolved at creation time
     * from the shipped rule (or the team override) and stored on the row.
     */
    public function create(Team $team, array $data, ?User $user, string $via = 'dashboard'): Action
    {
        $actionType = trim((string) ($data['action_type'] ?? 'unknown'));
        $rule = $this->rules->resolveRule($actionType, $team);

        $action = Action::create([
            'team_id' => $team->id,
            'action_type' => $rule['action_type'],
            'intent' => trim((string) ($data['intent'] ?? '')),
            'target' => trim((string) ($data['target'] ?? '')),
            'expected_effect' => trim((string) ($data['expected_effect'] ?? '')),
            'status' => 'proposed',
            'reversible' => $rule['reversible'],
            'undo_reason' => $rule['undo_behavior'],
            'created_by' => $user?->id,
        ]);

        $this->audit($action, $team, 'action.created', $user, null, 'proposed',
            "Action recorded via {$via}: {$action->intent} ({$rule['source']})");

        return $action;
    }

    /**
     * Execute an action: apply the simulated effect and mark it executed.
     */
    public function execute(Action $action, ?User $user): array
    {
        if ($action->status === 'executed') {
            return [
                'ok' => false,
                'message' => 'This action has already been executed.',
            ];
        }

        if ($action->status === 'undone') {
            return [
                'ok' => false,
                'message' => 'This action was undone; execute it again to apply the effect.',
            ];
        }

        ActionEffect::create([
            'action_id' => $action->id,
            'effect_type' => $this->rules->effectTypeFor($action->action_type),
            'payload' => [
                'description' => $action->expected_effect,
                'target' => $action->target,
            ],
            'state' => 'applied',
        ]);

        $action->update([
            'status' => 'executed',
            'executed_at' => now(),
        ]);

        $this->audit($action, $action->team, 'action.executed', $user, 'proposed', 'executed',
            "Effect applied: {$action->expected_effect} on {$action->target}");

        return [
            'ok' => true,
            'message' => 'Executed. The effect is recorded in the action timeline.',
        ];
    }

    /**
     * Undo an action. Only reversible actions can be undone; an irreversible
     * one is blocked and the reason is written to the audit trail.
     */
    public function undo(Action $action, ?User $user): array
    {
        if ($action->status === 'undone') {
            return [
                'ok' => false,
                'message' => 'This action is already undone.',
            ];
        }

        if ($action->status !== 'executed') {
            return [
                'ok' => false,
                'message' => 'Nothing to undo yet — this action has not been executed.',
            ];
        }

        $rule = $this->rules->resolveRule($action->action_type, $action->team);

        if (! $rule['reversible']) {
            $action->update(['undo_reason' => $rule['undo_behavior']]);

            $this->audit($action, $action->team, 'action.undo_blocked', $user, 'executed', 'executed',
                'Undo blocked — '.$rule['undo_behavior']);

            return [
                'ok' => false,
                'message' => 'Undo blocked — '.$rule['undo_behavior'],
            ];
        }

        foreach ($action->effects as $effect) {
            $effect->update(['state' => 'reverted']);
        }

        $action->update([
            'status' => 'undone',
            'undone_at' => now(),
            'undo_reason' => $rule['undo_behavior'],
        ]);

        $this->audit($action, $action->team, 'action.undone', $user, 'executed', 'undone',
            'Undo applied — '.$rule['undo_behavior']);

        return [
            'ok' => true,
            'message' => 'Undone. '.$rule['undo_behavior'],
        ];
    }

    /**
     * Edit a proposed action. Only proposed actions are editable — once an
     * effect has been applied the record is history.
     */
    public function update(Action $action, array $data, ?User $user): array
    {
        if ($action->status !== 'proposed') {
            return [
                'ok' => false,
                'message' => 'Only a proposed action can be edited. Executed and undone actions are kept as recorded.',
            ];
        }

        $action->update([
            'intent' => trim((string) $data['intent']),
            'target' => trim((string) $data['target']),
            'expected_effect' => trim((string) $data['expected_effect']),
        ]);

        $this->audit($action, $action->team, 'action.updated', $user, 'proposed', 'proposed',
            'Action details edited before execution');

        return [
            'ok' => true,
            'message' => 'Action updated.',
        ];
    }

    /**
     * Delete an action. Its effects and audit rows are removed with it
     * (cascade on action_id).
     */
    public function delete(Action $action, ?User $user): void
    {
        /*
         * The delete event is recorded with no action_id so it survives the
         * cascade that removes the action's own audit rows — the trail still
         * shows that the action existed and was deleted.
         */
        $this->audit(null, $action->team, 'action.deleted', $user, $action->status, null,
            "Action #{$action->id} ({$action->intent}) deleted; its audit events were removed with it");

        $action->delete();
    }

    /**
     * Append an audit row. Nothing in the app edits or removes these.
     */
    public function audit(?Action $action, Team $team, string $type, ?User $user, ?string $before, ?string $after, string $reason): AuditEvent
    {
        return AuditEvent::create([
            'action_id' => $action?->id,
            'team_id' => $team->id,
            'event_type' => $type,
            'user_id' => $user?->id,
            'status_before' => $before,
            'status_after' => $after,
            'reason' => $reason,
        ]);
    }
}
