<?php

namespace Tests\Feature;

use App\Models\Audit;
use App\Models\AuditTask;
use App\Models\ExitPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditTest extends TestCase
{
    use RefreshDatabase;

    protected function user(): User
    {
        return User::create([
            'workos_id' => 'user_workos_1',
            'email' => 'ana@example.com',
            'display_name' => 'Ana',
        ]);
    }

    public function test_guests_are_sent_to_sign_in_from_every_signed_in_page(): void
    {
        foreach (['/dashboard', '/audit', '/exit-plan', '/artifacts', '/billing', '/settings', '/review-queue', '/audits'] as $path) {
            $response = $this->get($path);

            $response->assertRedirect('/login');
        }
    }

    public function test_visitors_can_read_the_landing_and_sample_pages(): void
    {
        $this->get('/')->assertOk();
        $this->get('/sample')->assertOk();
    }

    public function test_starting_an_audit_creates_an_audit_row(): void
    {
        $response = $this->actingAs($this->user())
            ->post('/audit', ['week_start' => '2026-11-21']);

        $response->assertRedirect();

        $audit = Audit::first();

        $this->assertNotNull($audit);
        $this->assertSame('draft', $audit->status);
        $this->assertNull($audit->fake_work_score);
    }

    public function test_adding_a_task_stores_its_pattern_and_score_in_the_database(): void
    {
        $audit = Audit::create([
            'user_id' => $this->user()->id,
            'week_start' => '2026-11-21',
            'status' => 'draft',
        ]);

        $this->actingAs($audit->user)
            ->post('/audit/'.$audit->id.'/tasks', [
                'day' => 1,
                'task_text' => 'Send weekly status update to leadership',
                'category' => 'theater',
            ])
            ->assertRedirect();

        $task = AuditTask::first();

        $this->assertSame('status theater', $task->pattern);
        $this->assertSame(1.0, (float) $task->score);
    }

    public function test_deleting_a_task_removes_the_row(): void
    {
        $audit = Audit::create([
            'user_id' => $this->user()->id,
            'week_start' => '2026-11-21',
            'status' => 'draft',
        ]);

        $task = AuditTask::createForAudit($audit, 1, 'Attend alignment meeting', 'theater');

        $this->actingAs($audit->user)
            ->delete('/audit/'.$audit->id.'/tasks/'.$task->id)
            ->assertRedirect();

        $this->assertSame(0, AuditTask::count());
    }

    public function test_saving_an_empty_audit_reports_an_error_and_stores_no_score(): void
    {
        $audit = Audit::create([
            'user_id' => $this->user()->id,
            'week_start' => '2026-11-21',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($audit->user)->post('/audit/'.$audit->id.'/save');

        $response->assertRedirect('/audit/'.$audit->id);
        $this->assertNotNull($response->getSession()->get('error'));
        $this->assertNull($audit->fresh()->fake_work_score);
    }

    public function test_saving_the_prd_seed_week_stores_its_score_and_top_patterns(): void
    {
        $user = $this->user();

        $audit = Audit::create([
            'user_id' => $user->id,
            'week_start' => '2026-11-21',
            'status' => 'draft',
        ]);

        foreach ([
            [1, 'Send weekly status update to leadership', 'theater'],
            [2, 'Attend alignment meeting', 'theater'],
            [3, 'Update dashboard metrics', 'theater'],
            [4, 'Email chain about ticket', 'theater'],
            [5, 'Review approval workflow', 'unclear'],
            [6, 'Build customer churn dashboard', 'real'],
            [7, 'Write customer problem map', 'real'],
        ] as [$day, $text, $category]) {
            AuditTask::createForAudit($audit, $day, $text, $category);
        }

        $this->actingAs($user)->post('/audit/'.$audit->id.'/save')->assertRedirect();

        $audit = $audit->fresh();

        $this->assertSame('scored', $audit->status);
        $this->assertSame(64.3, $audit->fake_work_score);
        $this->assertSame(['status theater', 'meeting theater', 'dashboard theater'], $audit->topPatterns());
    }

    public function test_export_creates_an_exit_plan_draft_mapped_from_the_top_pattern(): void
    {
        $user = $this->user();

        $audit = Audit::create([
            'user_id' => $user->id,
            'week_start' => '2026-11-21',
            'status' => 'draft',
        ]);

        AuditTask::createForAudit($audit, 1, 'Send weekly status update to leadership', 'theater');
        AuditTask::createForAudit($audit, 2, 'Attend alignment meeting', 'theater');

        $response = $this->actingAs($user)->post('/audit/'.$audit->id.'/export');

        $plan = ExitPlan::first();

        $response->assertRedirect('/exit-plan/'.$plan->id);
        $this->assertSame('draft', $plan->status);
        $this->assertSame('one-page outcome brief showing business result', $plan->deliverable);
        $this->assertSame('outcome writing', $plan->skill);
        $this->assertSame('operations manager', $plan->role);
    }

    public function test_a_draft_exit_plan_does_not_export_and_a_locked_page_is_not_readable_by_others(): void
    {
        $user = $this->user();
        $other = User::create([
            'workos_id' => 'user_workos_2',
            'email' => 'other@example.com',
            'display_name' => 'Other',
        ]);

        $audit = Audit::create(['user_id' => $user->id, 'week_start' => '2026-11-21', 'status' => 'draft']);
        AuditTask::createForAudit($audit, 1, 'Email chain about ticket', 'theater');

        $plan = ExitPlan::fromAudit($audit, $user);

        $this->actingAs($user)
            ->get('/exit-plan/'.$plan->id.'/export')
            ->assertRedirect('/exit-plan/'.$plan->id);

        $this->actingAs($other)
            ->get('/exit-plan/'.$plan->id)
            ->assertNotFound();
    }
}
