<?php

namespace Tests\Feature;

use App\Models\LearningArtifact;
use App\Models\LearningSprint;
use App\Models\LearningSubscription;
use App\Models\LearningUser;
use App\Models\LearningUserSprint;
use Database\Seeders\SprintSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use WorkOS\WorkOS;

class SprintLoopTest extends TestCase
{
    use RefreshDatabase;

    protected function learner(string $email = 'maya@example.com'): LearningUser
    {
        return LearningUser::create([
            'name' => 'Maya',
            'email' => $email,
            'workos_user_id' => 'workos_'.str_replace('@', '_', $email),
            'role' => 'learner',
        ]);
    }

    protected function reviewer(): LearningUser
    {
        return LearningUser::create([
            'name' => 'Staff Reviewer',
            'email' => 'reviewer@example.com',
            'workos_user_id' => 'workos_reviewer',
            'role' => 'reviewer',
        ]);
    }

    public function test_landing_page_shows_the_sprint_model_sample_and_plans(): void
    {
        $this->seed(SprintSeeder::class);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Sample sprint: Data Analytics');
        $response->assertSee('Install Python and Jupyter.');
        $response->assertSee('Sprint Membership');
        $response->assertSee('Start a sprint');
    }

    public function test_guests_are_redirected_to_sign_in_for_dashboard_and_billing(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/billing')->assertRedirect('/login');
    }

    public function test_the_landing_page_explains_when_the_shared_database_query_fails(): void
    {
        // Simulate an unreachable shared database: the rule table is gone,
        // so the sample-sprint query throws instead of rendering a sprint.
        Schema::drop('learning_sprints');

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('The shared database is not reachable right now', false);
        $response->assertSee('php artisan factory:db-status', false);
    }

    public function test_sign_in_page_offers_albert_pass(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Continue with Albert Pass');
    }

    public function test_sign_in_start_builds_the_authkit_redirect(): void
    {
        $response = $this->get('/auth/start');
        $target = (string) $response->headers->get('Location');

        $response->assertRedirect();
        $this->assertStringContainsString('user_management/authorize', $target);
        $this->assertStringContainsString('provider=authkit', $target);
        $this->assertStringContainsString('redirect_uri', $target);
    }

    public function test_sign_in_without_a_code_returns_to_the_login_page(): void
    {
        $response = $this->get('/authenticate');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
    }

    public function test_a_failed_workos_sign_in_shows_the_support_message(): void
    {
        config([
            'workos.client_id' => 'client_sprintloop_placeholder',
            'workos.api_key' => 'sk_sprintloop_placeholder',
        ]);

        // Point the SDK at a closed local port so the code exchange fails fast.
        WorkOS::setApiBaseUrl('http://127.0.0.1:5433');

        $response = $this->get('/authenticate?code=not_a_real_code');

        WorkOS::setApiBaseUrl('https://api.workos.com');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Sign-in failed', (string) session('error'));
    }

    public function test_every_logged_in_page_renders_for_a_real_learner(): void
    {
        $this->seed(SprintSeeder::class);
        $user = $this->learner();

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('No sprint yet');
        $this->actingAs($user)->get('/sprints/create')->assertOk()->assertSee('Goal');

        $this->actingAs($user)->post('/sprints', [
            'goal' => 'data analytics',
            'level' => 'Beginner',
            'time_hours' => 5,
        ]);

        $sprint = LearningUserSprint::where('user_id', $user->id)->first();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Active sprint: Data Analytics');

        $this->actingAs($user)->get(route('sprints.show', $sprint))->assertOk();

        $this->actingAs($user)->post(route('sprints.artifact', $sprint), [
            'title' => 'Churn insight',
            'body' => 'Churn dropped 12%.',
        ]);

        $this->actingAs($user)
            ->get(route('artifacts.show', $sprint->artifact))
            ->assertOk()
            ->assertSee('Churn insight');

        $this->actingAs($user)->get('/settings')->assertOk()->assertSee('Learning goal');
    }

    public function test_goal_matches_the_sprint_generation_rule_and_builds_the_checklist(): void
    {
        $this->seed(SprintSeeder::class);
        $user = $this->learner();

        $response = $this->actingAs($user)->post('/sprints', [
            'goal' => 'Move into data analytics with Python',
            'level' => 'Beginner',
            'time_hours' => 5,
        ]);

        $sprint = LearningUserSprint::where('user_id', $user->id)->first();

        $response->assertRedirect();
        $this->assertNotNull($sprint);
        $this->assertSame('Data Analytics', $sprint->rule->goal_category);
        $this->assertSame(6, $sprint->items->count());
        $this->assertSame(0, $sprint->progress_percent);
        $this->assertSame('active', $sprint->status);
        $this->assertSame(
            'Finish the checkpoint: submit the artifact.',
            $sprint->next_action,
        );
    }

    public function test_a_goal_with_no_keyword_match_uses_the_fallback_rule_and_says_so(): void
    {
        $this->seed(SprintSeeder::class);
        $user = $this->learner();

        $response = $this->actingAs($user)->post('/sprints', [
            'goal' => 'Learn competitive thalassography',
            'level' => 'Beginner',
            'time_hours' => 5,
        ]);

        $sprint = LearningUserSprint::where('user_id', $user->id)->first();

        $response->assertRedirect();
        $this->assertSame('Data Analytics', $sprint->rule->goal_category);
        $this->assertTrue($sprint->rule->fallback);
        $this->actingAs($user)
            ->get(route('sprints.show', $sprint))
            ->assertSee('Data Analytics fallback rule');
    }

    public function test_checklist_progress_is_stored_on_the_sprint(): void
    {
        $this->seed(SprintSeeder::class);
        $user = $this->learner();

        $this->actingAs($user)->post('/sprints', [
            'goal' => 'spreadsheet automation with pivot tables',
            'level' => 'Beginner',
            'time_hours' => 5,
        ]);

        $sprint = LearningUserSprint::where('user_id', $user->id)->first();
        $this->assertSame('Spreadsheet Automation', $sprint->rule->goal_category);

        foreach ($sprint->items()->take(3)->get() as $item) {
            $this->actingAs($user)->post(route('sprints.task.toggle', [$sprint, $item]), ['completed' => 1]);
        }

        $sprint->refresh();

        $this->assertSame(50, $sprint->progress_percent);
        $this->assertSame('active', $sprint->status);
    }

    public function test_artifact_submission_and_checkpoint_complete_the_sprint(): void
    {
        $this->seed(SprintSeeder::class);
        $user = $this->learner();

        $this->actingAs($user)->post('/sprints', [
            'goal' => 'data analytics',
            'level' => 'Beginner',
            'time_hours' => 5,
        ]);

        $sprint = LearningUserSprint::where('user_id', $user->id)->first();

        $this->actingAs($user)->post(route('sprints.artifact', $sprint), [
            'title' => 'One-page insight on churn',
            'body' => 'Churn dropped 12% after the onboarding change.',
        ]);

        $sprint->refresh();
        $this->assertSame('submitted', $sprint->artifact->review_status);
        $this->assertSame('Finish the checkpoint: submit the artifact.', $sprint->next_action);

        $this->actingAs($user)->post(route('sprints.checkpoint', $sprint));

        foreach ($sprint->items as $item) {
            $this->actingAs($user)->post(route('sprints.task.toggle', [$sprint, $item]), ['completed' => 1]);
        }

        $sprint->refresh();
        $this->assertSame(100, $sprint->progress_percent);
        $this->assertSame('completed', $sprint->status);
        $this->assertSame(
            'Book the next sprint: choose the next goal from the Sprint Generation Rule table.',
            $sprint->next_action,
        );
    }

    public function test_an_artifact_submission_with_no_content_is_rejected(): void
    {
        $this->seed(SprintSeeder::class);
        $user = $this->learner();

        $this->actingAs($user)->post('/sprints', [
            'goal' => 'data analytics',
            'level' => 'Beginner',
            'time_hours' => 5,
        ]);

        $sprint = LearningUserSprint::where('user_id', $user->id)->first();

        $response = $this->actingAs($user)->post(route('sprints.artifact', $sprint), []);

        $response->assertRedirect();
        $response->assertSessionHas('errors');
        $this->assertSame(0, LearningArtifact::count());
    }

    public function test_a_failed_upload_keeps_the_text_and_asks_for_a_retry(): void
    {
        $this->seed(SprintSeeder::class);
        $user = $this->learner();

        $this->actingAs($user)->post('/sprints', [
            'goal' => 'data analytics',
            'level' => 'Beginner',
            'time_hours' => 5,
        ]);

        $sprint = LearningUserSprint::where('user_id', $user->id)->first();

        // Point the public disk at a root that cannot exist, so the save throws.
        config(['filesystems.disks.public.root' => '/definitely-not-a-real-disk/artifacts']);

        $path = storage_path('app/artifact-upload-test.txt');
        file_put_contents($path, 'churn chart export');

        $response = $this->actingAs($user)->post(route('sprints.artifact', $sprint), [
            'title' => 'Churn insight',
            'body' => 'Churn dropped 12% after the onboarding change.',
            'file' => new UploadedFile($path, 'churn.csv', null, null, true),
        ]);

        unlink($path);

        $response->assertRedirect(route('sprints.show', $sprint));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('upload failed', (string) session('error'));
        $this->assertSame('Churn insight', session()->getOldInput('title'));
        $this->assertSame(0, LearningArtifact::count());
    }

    public function test_reflection_is_saved_in_the_database(): void
    {
        $this->seed(SprintSeeder::class);
        $user = $this->learner();

        $this->actingAs($user)->post('/sprints', [
            'goal' => 'data analytics',
            'level' => 'Beginner',
            'time_hours' => 5,
        ]);

        $sprint = LearningUserSprint::where('user_id', $user->id)->first();

        $this->actingAs($user)->post(route('sprints.reflection', $sprint), [
            'reflection_text' => 'I can read a CSV and make one chart now.',
        ]);

        $this->assertSame(
            'I can read a CSV and make one chart now.',
            $sprint->reflection->reflection_text,
        );
    }

    public function test_free_learners_cannot_receive_a_review(): void
    {
        $this->seed(SprintSeeder::class);
        $user = $this->learner();
        $reviewer = $this->reviewer();

        $this->actingAs($user)->post('/sprints', [
            'goal' => 'data analytics',
            'level' => 'Beginner',
            'time_hours' => 5,
        ]);

        $sprint = LearningUserSprint::where('user_id', $user->id)->first();
        $this->actingAs($user)->post(route('sprints.artifact', $sprint), [
            'title' => 'Churn insight',
            'body' => 'Churn dropped 12%.',
        ]);

        $response = $this->actingAs($reviewer)->post(route('artifacts.review', $sprint->artifact), [
            'feedback' => 'Good chart, add the source.',
            'next_sprint_goal' => 'SQL dashboards',
        ]);

        $response->assertSessionHas('error');
        $this->assertSame(0, $sprint->artifact->reviews()->count());
        $this->assertSame('submitted', $sprint->artifact->review_status);
    }

    public function test_a_reviewer_saves_feedback_and_the_next_sprint_goal_for_a_paid_learner(): void
    {
        $this->seed(SprintSeeder::class);
        $user = $this->learner();
        $reviewer = $this->reviewer();

        $this->actingAs($user)->post('/sprints', [
            'goal' => 'data analytics',
            'level' => 'Beginner',
            'time_hours' => 5,
        ]);

        $sprint = LearningUserSprint::where('user_id', $user->id)->first();
        $this->actingAs($user)->post(route('sprints.artifact', $sprint), [
            'title' => 'Churn insight',
            'body' => 'Churn dropped 12%.',
        ]);

        LearningSubscription::create([
            'user_id' => $user->id,
            'plan' => 'sprint_pass',
            'status' => 'active',
        ]);

        $this->actingAs($reviewer)->post(route('artifacts.review', $sprint->artifact), [
            'feedback' => 'Strong insight. Add the query you used.',
            'next_sprint_goal' => 'Build a SQL dashboard',
        ]);

        $sprint->refresh();

        $this->assertSame('reviewed', $sprint->artifact->review_status);
        $this->assertSame('reviewed', $sprint->status);
        $this->assertSame('Build a SQL dashboard', $sprint->artifact->reviews->first()->next_sprint_goal);
    }

    public function test_the_review_queue_is_only_for_reviewers_and_only_shows_paid_artifacts(): void
    {
        $this->seed(SprintSeeder::class);
        $user = $this->learner();

        $this->actingAs($user)->post('/sprints', [
            'goal' => 'data analytics',
            'level' => 'Beginner',
            'time_hours' => 5,
        ]);

        $sprint = LearningUserSprint::where('user_id', $user->id)->first();
        $this->actingAs($user)->post(route('sprints.artifact', $sprint), [
            'title' => 'Churn insight',
            'body' => 'Churn dropped 12%.',
        ]);

        $this->actingAs($user)->get('/review-queue')->assertSee('does not have the reviewer role');

        LearningSubscription::create([
            'user_id' => $user->id,
            'plan' => 'membership',
            'status' => 'active',
        ]);

        $this->actingAs($this->reviewer())->get('/review-queue')->assertSee('Churn insight');
    }

    public function test_sprint_history_exports_as_csv_from_the_database(): void
    {
        $this->seed(SprintSeeder::class);
        $user = $this->learner();

        $this->actingAs($user)->post('/sprints', [
            'goal' => 'data analytics',
            'level' => 'Beginner',
            'time_hours' => 5,
        ]);

        $response = $this->actingAs($user)->get('/settings/export');

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $csv = $response->getContent();
        $this->assertStringContainsString('goal,goal_category,level,time_hours,status,progress_percent', $csv);
        $this->assertStringContainsString('data analytics', $csv);
        $this->assertSame(2, count(explode("\n", trim($csv))));
    }

    public function test_sprint_of_another_user_is_not_accessible(): void
    {
        $this->seed(SprintSeeder::class);
        $owner = $this->learner();
        $other = $this->learner('other@example.com');

        $this->actingAs($owner)->post('/sprints', [
            'goal' => 'web development',
            'level' => 'Beginner',
            'time_hours' => 5,
        ]);

        $sprint = LearningUserSprint::where('user_id', $owner->id)->first();

        $this->actingAs($other)->get(route('sprints.show', $sprint))->assertForbidden();
    }

    public function test_the_rule_table_is_seeded_with_six_rules_and_a_fallback(): void
    {
        $this->seed(SprintSeeder::class);

        $this->assertSame(6, LearningSprint::count());
        $this->assertSame(1, LearningSprint::where('fallback', true)->count());

        [$rule, $matched] = LearningSprint::matchRule('prompt writing for managers', 'Beginner', 5);
        $this->assertTrue($matched);
        $this->assertSame('Prompt Writing', $rule->goal_category);
    }
}
