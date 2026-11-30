<?php

namespace Database\Seeders;

use App\Models\AssistantResponse;
use App\Models\Audit;
use App\Models\AuditEvent;
use App\Models\Detail;
use App\Models\ForgetEvent;
use App\Models\PilotStatus;
use App\Models\Rule;
use App\Models\SampleTask;
use App\Models\User;
use Illuminate\Database\Seeder;

class WarmSignalSeeder extends Seeder
{
    /**
     * The PRD's seed audit: "Clarity Assistant pilot" marked public so the
     * landing page can show it read-only, with the vegetarian rule, the sample
     * task, and one Ask / Why / Forget event each.
     *
     * Run: php artisan db:seed --class=WarmSignalSeeder
     */
    public function run(): void
    {
        if (Audit::where('name', 'Clarity Assistant pilot')->exists()) {
            return;
        }

        $user = User::firstOrCreate(
            ['email' => 'demo@warmsignal.test'],
            ['name' => 'WarmSignal demo', 'workos_id' => 'demo_user']
        );

        $audit = Audit::create([
            'user_id' => $user->id,
            'name' => 'Clarity Assistant pilot',
            'status' => 'public',
        ]);

        $rule = Rule::create(array_merge(Rule::SAMPLE, ['audit_id' => $audit->id]));

        $detail = Detail::create([
            'audit_id' => $audit->id,
            'rule_id' => $rule->id,
            'detail' => $rule->detail,
            'active' => true,
        ]);

        $task = SampleTask::create([
            'audit_id' => $audit->id,
            'task_text' => 'Plan a dinner for 4 people, with vegetarian options.',
        ]);

        AssistantResponse::create([
            'audit_id' => $audit->id,
            'task_id' => $task->id,
            'detail_id' => $detail->id,
            'action' => 'ask',
            'reply' => $rule->reply_ask,
        ]);

        AssistantResponse::create([
            'audit_id' => $audit->id,
            'task_id' => $task->id,
            'detail_id' => $detail->id,
            'action' => 'why',
            'reply' => $rule->reply_why,
        ]);

        AuditEvent::create([
            'audit_id' => $audit->id,
            'event_type' => 'audit_created',
            'payload' => ['text' => 'Audit "Clarity Assistant pilot" created with the sample rule ("'.$rule->keyword.'").'],
        ]);

        AuditEvent::create([
            'audit_id' => $audit->id,
            'event_type' => 'task_added',
            'payload' => ['text' => 'Sample task added: "'.$task->task_text.'"', 'task' => $task->task_text],
        ]);

        AuditEvent::create([
            'audit_id' => $audit->id,
            'event_type' => 'assistant_ask',
            'payload' => ['text' => $rule->reply_ask, 'detail' => $detail->detail],
        ]);

        AuditEvent::create([
            'audit_id' => $audit->id,
            'event_type' => 'assistant_why',
            'payload' => ['text' => $rule->reply_why, 'detail' => $detail->detail],
        ]);

        // The Forget this event in the sample audit: the detail is removed,
        // not deleted, so the audit still shows what was used.
        $detail->update(['active' => false]);

        ForgetEvent::create([
            'audit_id' => $audit->id,
            'detail_id' => $detail->id,
            'forgotten_at' => now(),
        ]);

        AuditEvent::create([
            'audit_id' => $audit->id,
            'event_type' => 'detail_removed',
            'payload' => ['text' => 'Detail removed: "'.$detail->detail.'"', 'detail' => $detail->detail],
        ]);

        PilotStatus::create([
            'audit_id' => $audit->id,
            'buyer_name' => 'Clarity Assistant',
            'status' => 'pending',
            'paid_amount' => null,
            'paid_at' => null,
        ]);
    }
}
