<?php

namespace App\Services;

use App\Models\Message;
use App\Models\Rule;
use App\Models\Target;
use App\Models\Teardown;

/**
 * Rule-based teardown generation (the PRD is explicit: no AI chatbot, the
 * teardown comes from stored evidence plus the rule row). The generated
 * message follows the PRD's copyable template.
 */
class TeardownGenerator
{
    /**
     * Build a teardown from the target's most recent triggered check, and
     * queue the outreach message it produces.
     */
    public function generateFromLatestTrigger(Target $target): ?Teardown
    {
        $check = $target->checks()->where('status', 'triggered')->orderByDesc('checked_at')->first();

        if (! $check) {
            return null;
        }

        $rule = Rule::where('trigger_type', $check->trigger_type)->first();

        $teardown = Teardown::create([
            'target_id' => $target->id,
            'trigger_type' => $check->trigger_type,
            'issue' => $rule ? $rule->rule_text : $check->evidence_text,
            'evidence' => $check->evidence_text,
            'why_it_matters' => $rule ? $rule->why_it_matters : 'The trigger was observed on the target page.',
            'fix' => $rule ? $rule->fix : 'Fix the observed issue.',
            'estimated_impact' => $rule ? $rule->estimated_impact : 'proposal',
            'generated_at' => now(),
        ]);

        Message::create([
            'teardown_id' => $teardown->id,
            'body' => $this->messageBody($teardown, $target),
            'status' => 'Draft',
        ]);

        return $teardown;
    }

    /**
     * The PRD's copyable message template, filled from the teardown row.
     */
    public function messageBody(Teardown $teardown, Target $target): string
    {
        $firstName = trim(explode(' ', $target->recipient_name)[0]) ?: 'there';

        return implode("\n\n", [
            'Hi '.$firstName.',',
            'I noticed '.$target->company.' has a problem: '.$teardown->issue,
            'Fix: '.$teardown->fix,
            'Impact: '.$teardown->estimated_impact,
            'Reply if you want the full teardown.',
        ]);
    }
}
