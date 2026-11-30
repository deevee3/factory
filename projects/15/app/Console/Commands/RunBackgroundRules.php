<?php

namespace App\Console\Commands;

use App\Models\Reminder;
use App\Models\Suggestion;
use App\Models\User;
use App\Services\RuleEngine;
use Illuminate\Console\Command;

class RunBackgroundRules extends Command
{
    /**
     * The Laravel scheduler calls this every RULE_SCHEDULE_MINUTES minutes
     * (see routes/console.php). Scheduled rule runs and reminder creation are
     * Pro features; Free accounts run the rules from the dashboard.
     */
    protected $signature = 'afterthought:run-rules';

    protected $description = 'Re-run the proactive rule engine for signed-in users and create reminders for accepted suggestions.';

    public function handle(): int
    {
        $engine = new RuleEngine();
        $createdSuggestions = 0;
        $createdReminders = 0;
        $skipped = 0;

        foreach (User::all() as $user) {
            if (! $user->isPro()) {
                $skipped++;

                continue;
            }

            $createdSuggestions += $engine->run($user);

            foreach (Suggestion::where('user_id', $user->id)->where('status', 'accepted')->get() as $suggestion) {
                if (Reminder::forAcceptedSuggestion($suggestion)) {
                    $createdReminders++;
                }
            }
        }

        $this->info("Rule runs: {$createdSuggestions} new suggestion(s), {$createdReminders} new reminder(s). {$skipped} Free account(s) skipped (scheduled runs are Pro).");

        // Mark reminders that are due as overdue, so the Reminders page shows them.
        Reminder::where('status', 'scheduled')
            ->where('due_at', '<=', now())
            ->update(['status' => 'overdue']);

        return self::SUCCESS;
    }
}
