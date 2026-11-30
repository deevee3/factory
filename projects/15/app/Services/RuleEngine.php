<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\InboxMessage;
use App\Models\Rule;
use App\Models\RuleRun;
use App\Models\Suggestion;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * The proactive rule engine: it scans the rows already stored for a user
 * (calendar, inbox, tasks), scores the signals the rules describe, and creates
 * suggestions. Nothing here waits for a prompt — the app looks on its own.
 */
class RuleEngine
{
    /**
     * Run every enabled rule for a user and return how many suggestions were
     * created. Each rule execution is written to afterthought_rule_runs.
     */
    public function run(User $user): int
    {
        $created = 0;

        foreach (Rule::where('user_id', $user->id)->where('enabled', true)->orderBy('score', 'desc')->get() as $rule) {
            $run = RuleRun::create([
                'user_id' => $user->id,
                'rule_id' => $rule->id,
                'started_at' => Carbon::now(),
                'status' => 'running',
            ]);

            $made = 0;

            foreach ($this->matches($user, $rule) as $match) {
                if (Suggestion::where('user_id', $user->id)
                    ->where('rule_id', $rule->id)
                    ->where('body', $match['body'])
                    ->exists()) {
                    continue;
                }

                Suggestion::create([
                    'user_id' => $user->id,
                    'rule_id' => $rule->id,
                    'signal' => $rule->signal,
                    'score' => $rule->score,
                    'title' => $rule->suggestion,
                    'body' => $match['body'],
                    'status' => 'open',
                ]);

                $made++;
            }

            $run->update([
                'completed_at' => Carbon::now(),
                'status' => 'completed',
                'suggestions_created' => $made,
            ]);

            $created += $made;
        }

        return $created;
    }

    /**
     * Find stored rows that match a rule's keyword map.
     *
     * keyword_map shape:
     *   {"any_of": ["invoice","overdue"], "all_of": ["sarah","reply"],
     *    "sources": ["inbox","calendar","tasks"], "within_hours": 2}
     */
    public function matches(User $user, Rule $rule): array
    {
        $map = $rule->keyword_map ?? [];
        $sources = $map['sources'] ?? [];
        $anyOf = array_map('strtolower', $map['any_of'] ?? []);
        $allOf = array_map('strtolower', $map['all_of'] ?? []);
        $withinHours = isset($map['within_hours']) ? (int) $map['within_hours'] : null;

        $matches = [];

        if (in_array('inbox', $sources, true)) {
            foreach (InboxMessage::where('user_id', $user->id)->where('status', 'unread')->get() as $message) {
                $text = strtolower($message->sender.' '.$message->subject);

                if ($this->keywordsMatch($text, $anyOf, $allOf)) {
                    $matches[] = [
                        'source' => 'inbox',
                        'body' => 'I noticed: '.$message->subject.' from '.$message->sender
                            .' (unread, received '.$message->received_at->format('M j, H:i').').',
                    ];
                }
            }
        }

        if (in_array('calendar', $sources, true)) {
            foreach (CalendarEvent::where('user_id', $user->id)->orderBy('start_at')->get() as $event) {
                if ($withinHours !== null && ! $event->startingWithin($withinHours)) {
                    continue;
                }

                $text = strtolower($event->title.' '.$event->attendees);

                if ($this->keywordsMatch($text, $anyOf, $allOf)) {
                    $matches[] = [
                        'source' => 'calendar',
                        'body' => 'I noticed: '.$event->title.' starts '.$event->start_at->format('H:i')
                            .' (in '.(int) ceil($event->start_at->diffInMinutes(now()) / 60).' h, status '.$event->status.')',
                    ];
                }
            }
        }

        if (in_array('tasks', $sources, true)) {
            foreach (Task::where('user_id', $user->id)->where('status', '!=', 'done')->get() as $task) {
                $text = strtolower($task->title.' '.$task->status);

                if ($this->keywordsMatch($text, $anyOf, $allOf)) {
                    $matches[] = [
                        'source' => 'tasks',
                        'body' => 'I noticed: task "'.$task->title.'" is '.$task->status
                            .' (priority '.$task->priority.').',
                    ];
                }
            }
        }

        return $matches;
    }

    /**
     * Which enabled rules' keyword maps match a piece of text. Used by the Inbox
     * and Calendar pages to show the rule hits on a row.
     */
    public function matchingRules(User $user, string $text): array
    {
        $text = strtolower($text);
        $rules = [];

        foreach (Rule::where('user_id', $user->id)->where('enabled', true)->get() as $rule) {
            $map = $rule->keyword_map ?? [];
            $anyOf = array_map('strtolower', $map['any_of'] ?? []);
            $allOf = array_map('strtolower', $map['all_of'] ?? []);

            if ($this->keywordsMatch($text, $anyOf, $allOf)) {
                $rules[] = $rule;
            }
        }

        return $rules;
    }

    public function ruleNamesMatching(User $user, string $text): array
    {
        return array_map(fn (Rule $rule) => $rule->name, $this->matchingRules($user, $text));
    }

    private function keywordsMatch(string $text, array $anyOf, array $allOf): bool
    {
        if ($anyOf !== [] && ! $this->containsAny($text, $anyOf)) {
            return false;
        }

        if ($allOf !== [] && ! $this->containsAll($text, $allOf)) {
            return false;
        }

        return $anyOf !== [] || $allOf !== [];
    }

    private function containsAny(string $text, array $needles): bool
    {
        foreach ($needles as $needle) {
            if ($needle !== '' && str_contains($text, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function containsAll(string $text, array $needles): bool
    {
        foreach ($needles as $needle) {
            if ($needle === '' || ! str_contains($text, $needle)) {
                return false;
            }
        }

        return true;
    }
}
