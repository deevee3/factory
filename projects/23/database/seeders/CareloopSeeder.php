<?php

namespace Database\Seeders;

use App\Models\CategoryKeyword;
use App\Models\NextActionSignal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CareloopSeeder extends Seeder
{
    /**
     * Day-one data from the PRD: the rule tables, and the sample Rivera
     * household used as the demo on the landing page.
     *
     * Sample due dates are seeded relative to install time so the demo
     * always shows Overdue, Due today, and Upcoming items.
     */
    public function run(): void
    {
        $this->rules();
        $this->sampleWorkspace();
    }

    private function rules(): void
    {
        CategoryKeyword::truncate();
        NextActionSignal::truncate();

        foreach ([
            'Medication' => ['meds', 'pill', 'dose', 'prescription', 'refill'],
            'Appointment' => ['doctor', 'clinic', 'follow-up', 'dentist', 'hospital'],
            'Household' => ['cleaning', 'groceries', 'laundry', 'bills', 'repairs'],
            'Finances' => ['insurance', 'taxes', 'benefits', 'bills', 'payments'],
            'Emotional support' => ['call', 'visit', 'check-in', 'talk', 'support'],
        ] as $category => $keywords) {
            foreach ($keywords as $keyword) {
                CategoryKeyword::create(['category' => $category, 'keyword' => $keyword]);
            }
        }

        foreach ([
            'overdue' => 10,
            'due_today' => 5,
            'medication' => 4,
            'appointment' => 3,
            'household_or_financial' => 2,
            'assigned' => 1,
            'unassigned' => 0,
        ] as $signal => $score) {
            NextActionSignal::create(['signal' => $signal, 'score' => $score]);
        }
    }

    private function sampleWorkspace(): void
    {
        if (DB::table('careloop_workspaces')->where('user_id', null)->exists()) {
            return;
        }

        $workspaceId = DB::table('careloop_workspaces')->insertGetId([
            'user_id' => null,
            'parent_name' => 'Mother',
            'workspace_name' => 'Rivera family',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $helpers = [];
        foreach ([
            ['Sarah', 'Daughter', 'sarah@example.com'],
            ['Maya', 'Project manager', 'maya@example.com'],
            ['David', 'Son', 'david@example.com'],
        ] as [$name, $role, $email]) {
            $helpers[$name] = DB::table('careloop_helpers')->insertGetId([
                'workspace_id' => $workspaceId,
                'name' => $name,
                'role' => $role,
                'email' => $email,
                'created_at' => now(),
            ]);
        }

        foreach ([
            ['Refill lisinopril', 'Medication', -1, $helpers['Sarah']],
            ['Cardiology follow-up', 'Appointment', 0, $helpers['Maya']],
            ['Grocery run', 'Household', 3, $helpers['David']],
            ['Call mother once', 'Emotional support', 0, null],
            ['Pay water bill', 'Finances', -2, $helpers['Sarah']],
        ] as [$title, $category, $offset, $helperId]) {
            DB::table('careloop_tasks')->insert([
                'workspace_id' => $workspaceId,
                'title' => $title,
                'category' => $category,
                'due_date' => now()->addDays($offset)->toDateString(),
                'status' => 'open',
                'assigned_helper_id' => $helperId,
                'notes' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('careloop_medications')->insert([
            ['workspace_id' => $workspaceId, 'medication_name' => 'Lisinopril', 'dose' => '10 mg', 'frequency' => 'Daily', 'refill_due_date' => now()->subDay()->toDateString(), 'status' => 'open', 'notes' => 'Pharmacy: Corner Drug', 'created_at' => now(), 'updated_at' => now()],
            ['workspace_id' => $workspaceId, 'medication_name' => 'Vitamin D', 'dose' => '1000 IU', 'frequency' => 'Daily', 'refill_due_date' => now()->addDays(5)->toDateString(), 'status' => 'open', 'notes' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('careloop_appointments')->insert([
            ['workspace_id' => $workspaceId, 'provider' => 'Cardiology - Dr. Osei', 'date' => now()->toDateString(), 'time' => '14:00', 'location' => 'Riverside Clinic', 'status' => 'open', 'notes' => 'Bring the blood-pressure log', 'created_at' => now(), 'updated_at' => now()],
            ['workspace_id' => $workspaceId, 'provider' => 'Physical therapy', 'date' => now()->addDays(7)->toDateString(), 'time' => '10:30', 'location' => 'Rehab Center', 'status' => 'open', 'notes' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('careloop_care_notes')->insert([
            ['workspace_id' => $workspaceId, 'body' => 'Mother slept well; dizzy spells after the fall are easing.', 'created_at' => now()],
            ['workspace_id' => $workspaceId, 'body' => 'Sarah took the pharmacy run; refill picked up.', 'created_at' => now()],
        ]);
    }
}
