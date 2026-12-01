<?php

namespace Database\Seeders;

use App\Models\Couple;
use App\Models\CheckIn;
use App\Models\Conflict;
use App\Models\Keyword;
use App\Models\Rule;
use App\Models\SeedCheckIn;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the app: the rule table, the keyword map, and the pilot couple's
     * three day-one check-ins (PRD "Rules and seed data"). Everything is
     * idempotent, so re-running the seeder does not duplicate rows.
     */
    public function run(): void
    {
        $this->seedRules();
        $this->seedKeywords();
        $this->seedPilotCouple();
    }

    private function seedRules(): void
    {
        $rules = [
            [
                'condition_json' => json_encode(['type' => 'stress_streak', 'partner' => 'A', 'threshold' => 4, 'days' => 3]),
                'action_type' => 'Conversation prompt',
                'action_text' => 'Ask: "What would make this week easier?" and listen for ten minutes.',
                'priority' => 1,
            ],
            [
                'condition_json' => json_encode(['type' => 'stress_streak', 'partner' => 'B', 'threshold' => 4, 'days' => 3]),
                'action_type' => 'Boundary',
                'action_text' => 'Protect 15 minutes before bedtime for the couple.',
                'priority' => 2,
            ],
            [
                'condition_json' => json_encode(['type' => 'low_mood_both', 'threshold' => 2, 'days' => 2]),
                'action_type' => 'Gratitude practice',
                'action_text' => 'Each of you writes one thing you appreciated about the other today.',
                'priority' => 3,
            ],
            [
                'condition_json' => json_encode(['type' => 'conflict_keyword']),
                'action_type' => 'Conflict template',
                'action_text' => 'Fill the template: what happened, what each one needs, one next step.',
                'priority' => 4,
            ],
            [
                'condition_json' => json_encode(['type' => 'need_keyword', 'keywords' => ['help', 'time']]),
                'action_type' => 'Check-in',
                'action_text' => 'Ten-minute check-in: one partner speaks, the other listens without solving.',
                'priority' => 5,
            ],
        ];

        foreach ($rules as $rule) {
            Rule::firstOrCreate(
                ['condition_json' => $rule['condition_json']],
                $rule
            );
        }
    }

    private function seedKeywords(): void
    {
        $keywords = [
            ['keyword' => 'never', 'risk_type' => 'High conflict risk'],
            ['keyword' => 'always', 'risk_type' => 'High conflict risk'],
            ['keyword' => 'blame', 'risk_type' => 'High conflict risk'],
            ['keyword' => 'ignored', 'risk_type' => 'Connection risk'],
            ['keyword' => 'unfair', 'risk_type' => 'Boundary risk'],
            ['keyword' => 'shut out', 'risk_type' => 'Communication risk'],
            ['keyword' => 'resent', 'risk_type' => 'Escalation risk'],
        ];

        foreach ($keywords as $keyword) {
            Keyword::firstOrCreate(['keyword' => $keyword['keyword']], $keyword);
        }
    }

    private function seedPilotCouple(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'maya@example.com'],
            [
                'name' => 'Maya',
                'workos_id' => 'workos_demo_maya',
                'role' => 'user',
                'plan' => 'free',
            ]
        );

        $couple = Couple::firstOrCreate(
            ['user_id' => $user->id],
            [
                'partner_a_name' => 'Maya',
                'partner_b_name' => 'Jordan',
                'timezone' => 'America/Los_Angeles',
                'reminder_time' => '20:00',
            ]
        );

        // The three sample days from the PRD, placed in the current calendar
        // week so the weekly summary has something to read.
        $sample = [
            [
                'day' => Carbon::today()->startOfWeek()->toDateString(),
                'partner_a_mood' => 2, 'partner_a_stress' => 4,
                'partner_a_concern' => 'work', 'partner_a_need' => 'help with bedtime',
                'partner_b_mood' => 3, 'partner_b_stress' => 3,
                'partner_b_concern' => 'money', 'partner_b_need' => 'more time together',
                'conflict_text' => 'You never help with the kids.',
            ],
            [
                'day' => Carbon::today()->startOfWeek()->addDay()->toDateString(),
                'partner_a_mood' => 2, 'partner_a_stress' => 4,
                'partner_a_concern' => 'work', 'partner_a_need' => 'help with bedtime',
                'partner_b_mood' => 3, 'partner_b_stress' => 3,
                'partner_b_concern' => 'money', 'partner_b_need' => 'more time together',
                'conflict_text' => 'I feel ignored when you work late.',
            ],
            [
                'day' => Carbon::today()->startOfWeek()->addDays(2)->toDateString(),
                'partner_a_mood' => 2, 'partner_a_stress' => 4,
                'partner_a_concern' => 'work', 'partner_a_need' => 'help with bedtime',
                'partner_b_mood' => 3, 'partner_b_stress' => 3,
                'partner_b_concern' => 'money', 'partner_b_need' => 'more time together',
                'conflict_text' => 'It is unfair that I handle everything.',
            ],
        ];

        foreach ($sample as $day) {
            SeedCheckIn::firstOrCreate(
                ['couple_id' => $couple->id, 'day' => $day['day']],
                $day
            );

            // The same sample data, in the form the engine reads.
            foreach (['A' => 'partner_a', 'B' => 'partner_b'] as $partner => $prefix) {
                CheckIn::firstOrCreate(
                    ['couple_id' => $couple->id, 'partner' => $partner, 'day' => $day['day']],
                    [
                        'mood' => $day[$prefix.'_mood'],
                        'stress' => $day[$prefix.'_stress'],
                        'concern' => $day[$prefix.'_concern'],
                        'need' => $day[$prefix.'_need'],
                    ]
                );
            }

            Conflict::firstOrCreate(
                ['couple_id' => $couple->id, 'issue_text' => $day['conflict_text']],
                []
            );
        }
    }
}
