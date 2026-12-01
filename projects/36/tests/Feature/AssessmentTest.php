<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\ChecklistItem;
use App\Models\User;
use Tests\TestCase;

class AssessmentTest extends TestCase
{
    private function user(): User
    {
        return User::create([
            'name' => 'Marta',
            'email' => 'marta@example.com',
            'workos_id' => 'workos_marta',
        ]);
    }

    private function answers(): array
    {
        return [
            'label' => 'Marta',
            'age' => 58,
            'savings_band' => '10k_to_50k',
            'health_band' => 7,
            'skill_keyword' => 'operations',
            'desired_work_keyword' => 'consulting',
            'retirement_age' => 70,
            'available_hours' => 12,
            'income_need' => 900,
            'social_connection_need' => 'medium',
            'risk_tolerance' => 'medium',
        ];
    }

    public function test_the_assessment_form_offers_the_keywords_from_the_stored_keyword_map(): void
    {
        $response = $this->actingAs($this->user())->get('/assessments/new');

        $response->assertOk();
        $response->assertSee('The 10-question assessment');
        foreach (['operations', 'consulting', 'digital', 'trades', 'teaching', 'caregiving', 'community', 'volunteering', 'travel', 'learning', 'part-time', 'freelance', 'micro-business'] as $keyword) {
            $response->assertSee($keyword);
        }
    }

    public function test_submitting_the_assessment_saves_it_and_links_to_the_generated_plan(): void
    {
        $user = $this->user();

        $response = $this->actingAs($user)->post('/assessments', $this->answers());

        $assessment = Assessment::where('user_id', $user->id)->first();

        $this->assertNotNull($assessment);
        $this->assertSame(58, $assessment->age);
        $this->assertSame('Part-time work', $assessment->path->name);
        $this->assertSame('Savings $10k-$50k, work skill keyword, 6+ hours available', $assessment->matched_rule_label);
        $this->assertSame(900, $assessment->income_estimate);

        $response->assertRedirect(route('plan.show', $assessment));
        $response->assertSessionHas('status');
    }

    public function test_the_assessment_validates_age_savings_health_and_hours(): void
    {
        $user = $this->user();

        $cases = [
            ['age' => 44, 'field' => 'age', 'message' => 'The age must be between 45 and 70.'],
            ['age' => 71, 'field' => 'age', 'message' => 'The age must be between 45 and 70.'],
            ['health_band' => 0, 'field' => 'health_band', 'message' => 'The health band must be between 1 and 10.'],
            ['available_hours' => 45, 'field' => 'available_hours', 'message' => 'The available hours must be at most 40.'],
            ['savings_band' => 'millionaire', 'field' => 'savings_band', 'message' => null],
            ['social_connection_need' => 'sometimes', 'field' => 'social_connection_need', 'message' => null],
        ];

        foreach ($cases as $bad) {
            $response = $this->actingAs($user)->post('/assessments', array_merge($this->answers(), $bad));

            $response->assertRedirect('/assessments/new');
            $response->assertSessionHas('errors');

            if ($bad['message'] !== null) {
                // The form re-renders with the message next to the question.
                $this->actingAs($user)->get('/assessments/new')->assertSee($bad['message']);
            }
        }

        $this->assertSame(0, Assessment::where('user_id', $user->id)->count());
    }

    public function test_an_unknown_keyword_is_rejected_with_the_list_of_allowed_keywords(): void
    {
        $user = $this->user();

        $response = $this->actingAs($user)->post('/assessments', array_merge($this->answers(), ['skill_keyword' => 'skydiving']));

        $response->assertRedirect('/assessments/new');
        $this->assertStringContainsString('Unknown keyword "skydiving"', session('error'));
        $this->assertSame(0, Assessment::where('user_id', $user->id)->count());
    }

    public function test_generating_an_assessment_creates_30_dated_checklist_items_for_the_selected_path(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/assessments', $this->answers());

        $assessment = Assessment::where('user_id', $user->id)->first();
        $checklist = $assessment->checklist;

        $this->assertSame(30, $checklist->items->count());

        $categories = $checklist->items->pluck('category')->unique()->sort()->values()->all();
        $this->assertSame(['health_habit', 'income_experiment', 'skill', 'social_connection'], $categories);

        // The PRD's Part-time work template shows up in the generated items.
        $this->assertTrue(ChecklistItem::where('checklist_id', $checklist->id)
            ->where('title', 'like', '%Update résumé and LinkedIn%')
            ->exists());

        $this->assertSame(1, $checklist->items->min('due_day'));
        $this->assertSame(30, $checklist->items->max('due_day'));
    }

    public function test_assessment_history_lists_saved_assessments_and_their_paths(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/assessments', $this->answers());
        $this->actingAs($user)->post('/assessments', $this->answers() + ['label' => 'Marta again', 'available_hours' => 8]);

        $response = $this->actingAs($user)->get('/assessments');

        $response->assertOk();
        $response->assertSee('Assessment history');
        $response->assertSee('Part-time work');
        $response->assertSee('Export JSON');
        $this->assertSame(2, Assessment::where('user_id', $user->id)->count());
    }

    public function test_export_returns_the_assessment_path_checklist_and_progress_as_json(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/assessments', $this->answers());

        $assessment = Assessment::where('user_id', $user->id)->first();

        $response = $this->actingAs($user)->get(route('assessments.export', $assessment));

        $response->assertOk();
        $json = $response->json();

        $this->assertSame('Part-time work', $json['path']);
        $this->assertSame(900, $json['income_estimate_monthly']);
        $this->assertStringContainsString('Estimate only', $json['income_note']);
        $this->assertSame(30, count($json['checklist']['items']));
        $this->assertSame(0, $json['checklist']['progress']['percent']);
    }

    public function test_a_user_cannot_export_another_user_s_assessment(): void
    {
        $owner = $this->user();
        $this->actingAs($owner)->post('/assessments', $this->answers());
        $assessment = Assessment::where('user_id', $owner->id)->first();

        $other = User::create(['name' => 'Ray', 'email' => 'ray@example.com', 'workos_id' => 'workos_ray']);

        $this->actingAs($other)->get(route('assessments.export', $assessment))->assertForbidden();
        $this->actingAs($other)->get(route('plan.show', $assessment))->assertForbidden();
    }
}
