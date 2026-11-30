<?php

namespace App\Support;

use App\Models\CalendarEvent;
use App\Models\InboxMessage;
use App\Models\Profile;
use App\Models\Rule;
use App\Models\Source;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * The seed data the PRD ships on day one: the sample meetings, unread emails,
 * open tasks, deadlines, rules and keyword map.
 *
 * It is used twice:
 *   1. by the demo-data migration, so the landing page can show a non-interactive
 *      preview before anyone signs in;
 *   2. by DemoData::seed() on a user's first sign-in (and by "Reset demo data"
 *      in Settings), so every signed-in user has their own rows to work with.
 */
class DemoData
{
    /**
     * The PRD rule table and keyword map.
     */
    public static function rules(): array
    {
        return [
            [
                'name' => 'Invoice overdue',
                'signal' => 'invoice_overdue',
                'score' => 3,
                'suggestion' => 'Flag overdue invoice',
                'status_after_accept' => 'Waiting for approval',
                'keyword_map' => ['any_of' => ['invoice', 'overdue'], 'sources' => ['inbox', 'tasks']],
            ],
            [
                'name' => 'Meeting within 2 hours',
                'signal' => 'meeting_within_2h',
                'score' => 2,
                'suggestion' => 'Prepare meeting brief',
                'status_after_accept' => 'Draft ready',
                'keyword_map' => ['any_of' => ['kickoff', 'review'], 'sources' => ['calendar'], 'within_hours' => 2],
            ],
            [
                'name' => 'Reply requested',
                'signal' => 'reply_requested',
                'score' => 1,
                'suggestion' => 'Draft reply to Sarah',
                'status_after_accept' => 'Draft ready',
                'keyword_map' => ['all_of' => ['sarah', 'reply'], 'sources' => ['inbox']],
            ],
            [
                'name' => 'Newsletter',
                'signal' => 'newsletter',
                'score' => 0,
                'suggestion' => 'Ignore',
                'status_after_accept' => 'No action',
                'keyword_map' => ['any_of' => ['newsletter'], 'sources' => ['inbox']],
            ],
        ];
    }

    public static function calendarEvents(): array
    {
        $now = Carbon::now();

        return [
            ['title' => 'Client kickoff '.$now->copy()->addHour()->format('H:i'), 'start_at' => $now->copy()->addHour(), 'end_at' => $now->copy()->addHour()->addMinutes(30), 'attendees' => "Sarah, D\'Vaughn", 'status' => 'confirmed'],
            ['title' => 'Budget review '.$now->copy()->addHours(5)->format('H:i'), 'start_at' => $now->copy()->addHours(5), 'end_at' => $now->copy()->addHours(5)->addMinutes(45), 'attendees' => 'Finance team', 'status' => 'confirmed'],
            ['title' => 'Vendor call '.$now->copy()->addHours(7)->format('H:i'), 'start_at' => $now->copy()->addHours(7), 'end_at' => $now->copy()->addHours(7)->addMinutes(30), 'attendees' => 'Acme Ltd', 'status' => 'pending'],
        ];
    }

    public static function inboxMessages(): array
    {
        $now = Carbon::now();

        return [
            ['sender' => 'Sarah Chen', 'subject' => 'Reply needed on the Q2 deck', 'body' => 'Can you send the revised Q2 deck back today? The client wants the numbers before the kickoff.', 'received_at' => $now->copy()->subHours(2), 'status' => 'unread'],
            ['sender' => 'Acme Ltd Billing', 'subject' => 'Invoice overdue — INV-2291', 'body' => 'Invoice INV-2291 was due on the 1st and is still unpaid. Please settle it to avoid a late fee.', 'received_at' => $now->copy()->subDays(1), 'status' => 'unread'],
            ['sender' => "D\'Vaughn", 'subject' => 'Deadline: budget deck by Friday', 'body' => 'I need the budget deck in hand by Friday morning so we can review it with the board.', 'received_at' => $now->copy()->subDays(2), 'status' => 'unread'],
            ['sender' => 'Operations Weekly', 'subject' => 'This week in operations', 'body' => 'Roundup of tools, templates, and workflows worth a read when you have a spare minute.', 'received_at' => $now->copy()->subDays(3), 'status' => 'unread'],
        ];
    }

    public static function tasks(): array
    {
        $now = Carbon::now();

        return [
            ['title' => 'Prepare Q2 report', 'due_at' => $now->copy()->next('Friday'), 'priority' => 'high', 'status' => 'open'],
            ['title' => 'Renew domain', 'due_at' => $now->copy()->addDays(7), 'priority' => 'medium', 'status' => 'open'],
            ['title' => 'Invoice due today', 'due_at' => $now, 'priority' => 'high', 'status' => 'overdue'],
        ];
    }

    /**
     * Give a user the PRD seed data if they have no rules yet.
     */
    public static function seed(User $user): void
    {
        if (Rule::where('user_id', $user->id)->exists()) {
            return;
        }

        Profile::firstOrCreate(['user_id' => $user->id], [
            'timezone' => 'UTC',
            'notification_preferences' => ['email' => false, 'digest' => true],
            'import_limit' => 1,
            'plan' => 'free',
        ]);

        $sources = [];
        foreach (['calendar' => 'Demo calendar', 'inbox' => 'Demo inbox', 'tasks' => 'Demo tasks'] as $type => $name) {
            $sources[$type] = Source::create([
                'user_id' => $user->id,
                'type' => $type,
                'name' => $name,
                'source_ref' => 'seed',
                'imported_at' => Carbon::now(),
            ]);
        }

        foreach (self::rules() as $rule) {
            Rule::create(['user_id' => $user->id] + $rule);
        }

        foreach (self::calendarEvents() as $event) {
            CalendarEvent::create(['user_id' => $user->id, 'source_id' => $sources['calendar']->id] + $event);
        }

        foreach (self::inboxMessages() as $message) {
            InboxMessage::create(['user_id' => $user->id, 'source_id' => $sources['inbox']->id] + $message);
        }

        foreach (self::tasks() as $task) {
            Task::create(['user_id' => $user->id, 'source_id' => $sources['tasks']->id] + $task);
        }
    }
}
