<?php

namespace Database\Seeders;

use App\Models\LearningSprint;
use Illuminate\Database\Seeder;

class SprintSeeder extends Seeder
{
    /**
     * Seed the Sprint Generation Rule from the PRD: the six rule rows, the
     * keyword map, the checkpoint for each rule, and the fallback flag on
     * the Data Analytics Beginner row (also the sample sprint shown on the
     * landing page for Maya's data-analytics goal).
     */
    public function run(): void
    {
        $rules = [
            [
                'goal_category' => 'Data Analytics',
                'level' => 'Beginner',
                'time_hours' => 5,
                'keywords_json' => ['analytics', 'data', 'python', 'sql', 'dashboard'],
                'tasks_json' => [
                    'Install Python and Jupyter.',
                    'Load a sample CSV.',
                    'Clean one column.',
                    'Make one chart.',
                    'Write a 1-page insight.',
                    'Present the insight to a manager.',
                ],
                'resources_json' => [
                    'https://www.python.org',
                    'https://www.kaggle.com/datasets',
                    'https://support.google.com/docs/answer/185368',
                ],
                'checkpoint' => 'Submit one 1-page insight by end of week 2.',
                'fallback' => true,
            ],
            [
                'goal_category' => 'Web Development',
                'level' => 'Beginner',
                'time_hours' => 5,
                'keywords_json' => ['web', 'html', 'css', 'website', 'landing page'],
                'tasks_json' => [
                    'Create a simple web page.',
                    'Add CSS styling.',
                    'Add one image.',
                    'Add one form.',
                    'Deploy the page to a live URL.',
                    'Write a 1-page project summary.',
                ],
                'resources_json' => [
                    'https://developer.mozilla.org/en-US/docs/Web/HTML',
                    'https://developer.mozilla.org/en-US/docs/Web/CSS',
                    'https://pages.github.com',
                ],
                'checkpoint' => 'Publish one live web page by end of week 2.',
                'fallback' => false,
            ],
            [
                'goal_category' => 'Spreadsheet Automation',
                'level' => 'Beginner',
                'time_hours' => 5,
                'keywords_json' => ['excel', 'spreadsheet', 'pivot', 'formulas'],
                'tasks_json' => [
                    'Import a sample CSV into Google Sheets.',
                    'Create one pivot table.',
                    'Add one formula.',
                    'Create one dashboard.',
                    'Write a 1-page summary.',
                    'Share the summary with a manager.',
                ],
                'resources_json' => [
                    'https://support.google.com/docs/answer/185368',
                    'https://support.google.com/docs/answer/185368',
                    'https://support.google.com/docs/answer/185368',
                ],
                'checkpoint' => 'Submit one pivot-table dashboard by end of week 2.',
                'fallback' => false,
            ],
            [
                'goal_category' => 'Sales Copywriting',
                'level' => 'Beginner',
                'time_hours' => 5,
                'keywords_json' => ['sales', 'copy', 'email', 'landing page'],
                'tasks_json' => [
                    'Write one landing-page headline.',
                    'Write one product description.',
                    'Write one email draft.',
                    'Test two headlines.',
                    'Write a 1-page offer summary.',
                    'Send the offer summary to a manager.',
                ],
                'resources_json' => [
                    'https://www.copywriting.com',
                    'https://www.hubspot.com',
                    'https://www.mailchimp.com',
                ],
                'checkpoint' => 'Submit one landing-page copy draft by end of week 2.',
                'fallback' => false,
            ],
            [
                'goal_category' => 'Project Management',
                'level' => 'Intermediate',
                'time_hours' => 5,
                'keywords_json' => ['project', 'plan', 'manager', 'roadmap'],
                'tasks_json' => [
                    'Define one project goal.',
                    'Create a 2-week task list.',
                    'Identify three risks.',
                    'Create a weekly review checklist.',
                    'Write a 1-page status report.',
                    'Present the status report to a manager.',
                ],
                'resources_json' => [
                    'https://www.atlassian.com',
                    'https://www.notion.com',
                    'https://www.trello.com',
                ],
                'checkpoint' => 'Submit one 1-page status report by end of week 2.',
                'fallback' => false,
            ],
            [
                'goal_category' => 'Prompt Writing',
                'level' => 'Beginner',
                'time_hours' => 5,
                'keywords_json' => ['prompt', 'writing', 'ai writing'],
                'tasks_json' => [
                    'Write one prompt for a job task.',
                    'Write one prompt for a manager update.',
                    'Write one prompt for a customer email.',
                    'Compare two outputs.',
                    'Write a 1-page prompt guide.',
                    'Share the guide with a manager.',
                ],
                'resources_json' => [
                    'https://www.openai.com',
                    'https://www.promptingguide.ai',
                    'https://www.huggingface.co',
                ],
                'checkpoint' => 'Submit one 1-page prompt guide by end of week 2.',
                'fallback' => false,
            ],
        ];

        foreach ($rules as $rule) {
            LearningSprint::updateOrCreate(
                [
                    'goal_category' => $rule['goal_category'],
                    'level' => $rule['level'],
                    'time_hours' => $rule['time_hours'],
                ],
                $rule
            );
        }
    }
}
