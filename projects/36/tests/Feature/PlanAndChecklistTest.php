<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\PlanAccess;
use App\Models\User;
use Tests\TestCase;

class PlanAndChecklistTest extends TestCase
{
    private function userWithEmail(string $email): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'workos_id' => 'workos_'.$email,
        ]);
    }

    /**
     * A 62-year-old with over $50k saved, high risk tolerance and 15 hours a
     * week: PRD rule 2 (Micro-business), 15 hrs x $60/hr x 0.7 = $630/mo.
     */
    private function assess(User $user): Assessment
    {
        $this->actingAs($user)->post('/assessments', [
            'label' => 'Test',
            'age' => 62,
            'savings_band' => 'over_50k',
            'health_band' => 8,
            'skill_keyword' => 'digital',
            'desired_work_keyword' => 'freelance',
            'retirement_age' => 67,
            'available_hours' => 15,
            'income_need' => 1200,
            'social_connection_need' => 'medium',
            'risk_tolerance' => 'high',
        ]);

        return Assessment::where('user_id', $user->id)->first();
    }

    public function test_the_dashboard_offers_the_assessment_when_none_exists_yet(): void
    {
        $response = $this->actingAs($this->userWithEmail('dana@example.com'))->get('/dashboard');

        $response->assertOk();
        $response->assertSee('No assessment saved yet.');
        $response->assertSee('/assessments/new');
    }

    public function test_the_dashboard_shows_the_selected_path_and_links_to_the_plan(): void
    {
        $user = $this->userWithEmail('dana@example.com');
        $assessment = $this->assess($user);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $this->assertNotNull($assessment, 'The assessment is saved and the rule engine picked a path.');
        $response->assertSee('Micro-business');
        $response->assertSee('$630/mo estimated income');
        $response->assertSee('Estimate only — not investment, legal, or medical advice.');
    }

    public function test_the_plan_page_shows_the_matched_rule_and_the_income_estimate(): void
    {
        $user = $this->userWithEmail('dana@example.com');
        $assessment = $this->assess($user);

        $response = $this->actingAs($user)->get('/plan/'.$assessment->id);

        $response->assertOk();
        $response->assertSee('Plan: Micro-business');
        $response->assertSee('Rule that matched: Savings over $50k, medium/high risk, operations/consulting/digital/trades skill, 11+ hours');
        $response->assertSee('$630');
        $response->assertSee('Income figures are estimates, not');
        $response->assertSee('/checklist');
    }

    public function test_alternative_path_scores_are_locked_behind_the_full_plan(): void
    {
        $user = $this->userWithEmail('dana@example.com');
        $assessment = $this->assess($user);

        $response = $this->actingAs($user)->get('/plan/'.$assessment->id);

        $response->assertOk();
        $response->assertSee('Alternative path scores and why they scored lower are part');
        $response->assertSee('unlock the Full Plan ($99 one-time)');
        $this->assertFalse(str_contains($response->getContent(), '<th>Score</th>'));
    }

    public function test_the_full_plan_unlocks_the_alternative_path_scores(): void
    {
        $user = $this->userWithEmail('dana@example.com');
        $assessment = $this->assess($user);

        PlanAccess::grant($user->id, 'full_plan');

        $response = $this->actingAs($user)->get('/plan/'.$assessment->id);

        $response->assertOk();
        $this->assertTrue(str_contains($response->getContent(), '<th>Score</th>'), 'The paid plan shows the scoring table.');
        $response->assertSee('Community role');
        $response->assertSee('Rule matched: Savings over $50k, medium/high risk');
        $response->assertSee('"freelance" counted for Part-time work');
    }

    public function test_the_checklist_has_30_items_and_markingthem_done_updates_progress(): void
    {
        $user = $this->userWithEmail('dana@example.com');
        $assessment = $this->assess($user);
        $checklist = $assessment->checklist;

        $this->assertSame(30, $checklist->items->count());
        $this->assertSame([1, 2, 3, 4], $checklist->items->take(4)->pluck('due_day')->all());
        $this->assertTrue($checklist->items->contains('title', 'Income experiment (day 2): Test 3 customer conversations'));

        $this->actingAs($user)->get('/checklist')->assertSee('0 of 30 items done (0%)');

        foreach ($checklist->items->take(15) as $item) {
            $this->actingAs($user)->post('/checklist/items/'.$item->id, ['done' => 1, 'notes' => 'Did it'])->assertRedirect('/checklist');
        }

        $progress = $checklist->fresh()->progress();
        $this->assertSame(15, $progress['done']);
        $this->assertSame(50, $progress['percent']);

        $this->actingAs($user)->get('/checklist')->assertSee('15 of 30 items done (50%)');

        // Reopening an item takes it out of the progress count again.
        $first = $checklist->items->first();
        $this->actingAs($user)->post('/checklist/items/'.$first->id, ['done' => 0]);
        $this->assertSame('open', $first->fresh()->status);
        $this->assertSame(14, $checklist->fresh()->progress()['done']);
    }

    public function test_an_item_of_another_user_cannot_be_completed(): void
    {
        $owner = $this->userWithEmail('dana@example.com');
        $assessment = $this->assess($owner);
        $item = $assessment->checklist->items->first();

        $intruder = $this->userWithEmail('intruder@example.com');

        $this->actingAs($intruder)->post('/checklist/items/'.$item->id, ['done' => 1])->assertForbidden();

        $this->assertSame('open', $item->fresh()->status);
    }
}
