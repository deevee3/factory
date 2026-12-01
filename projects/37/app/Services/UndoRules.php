<?php

namespace App\Services;

use App\Models\ActionRule;
use App\Models\RuleOverride;
use App\Models\Team;

/*
 * The undo rule engine. Reversibility comes from the shipped rule rows
 * (undo_ledger_action_rules); a team override (undo_ledger_rule_overrides)
 * wins, but only for that team's actions.
 */
class UndoRules
{
    /**
     * Resolve the undo rule for an action type in a given team.
     *
     * Returns ['action_type', 'reversible', 'undo_behavior', 'source',
     * 'action_rule_id']. A team override wins over the shipped rule, but only
     * for that team's actions.
     */
    public function resolveRule(string $actionType, ?Team $team = null): array
    {
        $actionType = trim($actionType) !== '' ? trim($actionType) : 'unknown';

        $override = $team === null ? null : RuleOverride::query()
            ->where('team_id', $team->id)
            ->where('action_type', $actionType)
            ->orderBy('id')
            ->first();

        if ($override !== null) {
            return [
                'action_type' => $actionType,
                'reversible' => (bool) $override->reversible,
                'undo_behavior' => $override->undo_behavior,
                'source' => 'team override',
                'action_rule_id' => $override->action_rule_id,
            ];
        }

        $rule = ActionRule::query()
            ->where('action_type', $actionType)
            ->orderBy('id')
            ->first();

        if ($rule !== null) {
            return [
                'action_type' => $actionType,
                'reversible' => (bool) $rule->reversible,
                'undo_behavior' => $rule->undo_behavior,
                'source' => 'shipped rule',
                'action_rule_id' => $rule->id,
            ];
        }

        /*
         * An action type the app has no rule for is treated as irreversible:
         * without a stated undo behaviour there is nothing safe to reverse,
         * so the app blocks the undo and says why.
         */
        return [
            'action_type' => $actionType,
            'reversible' => false,
            'undo_behavior' => 'irreversible: no undo rule shipped for this action type',
            'source' => 'none',
            'action_rule_id' => null,
        ];
    }

    /**
     * The shipped rule rows, shown on the landing page and in settings.
     */
    public function shippedRules(): array
    {
        return ActionRule::query()->orderBy('id')->get()->all();
    }

    /**
     * The mock effect an executed action leaves behind, keyed by action type
     * (inbox / calendar / bank). No live integrations — the effect is stored
     * in the app, per the PRD.
     */
    public function effectTypeFor(string $actionType): string
    {
        return match($actionType) {
            'draft_email' => 'email_sent',
            'schedule_meeting' => 'meeting_added',
            'move_money' => 'transfer_recorded',
            default => 'generic_effect',
        };
    }
}
