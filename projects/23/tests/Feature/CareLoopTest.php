<?php

namespace Tests\Feature;

use App\Models\CareloopSubscription;
use App\Models\CareNote;
use App\Models\Appointment;
use App\Models\Helper;
use App\Models\Medication;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Cashier\Subscription as CashierSubscription;
use Tests\TestCase;

class CareLoopTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Every test starts from the same day-one state as `php artisan migrate
     * --seed`: the rule tables plus the demo household on the landing page.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed');
    }

    /**
     * A signed-in family account. WorkOS-only users have no local password:
     * sign-in is delegated to the shared Albert Pass application.
     */
    private function familyUser(string $name = 'June Alvarez', string $email = 'june@example.com'): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'workos_user_id' => 'workos_'.md5($email),
        ]);

        $user->ensureWorkspace();

        return $user;
    }

    public function test_landing_page_shows_the_brand_and_the_demo_household(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('CareLoop');
        $response->assertSee('One family dashboard for what is due, assigned, and missing.');
        $response->assertSee('Family Plan');
        $response->assertSee('$12/mo');
        $response->assertSee('Setup Plan');
        $response->assertSee('$99 one-time');
        $response->assertSee('Sample household: Rivera family');
        $response->assertSee('Refill lisinopril');
        $response->assertSee('no care data is stored before you sign in');
    }

    public function test_guests_are_redirected_to_sign_in_from_every_protected_page(): void
    {
        foreach (['/dashboard', '/billing', '/tasks', '/medications', '/appointments', '/helpers', '/notes', '/summary', '/settings'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_a_task_can_be_created_edited_completed_and_deleted(): void
    {
        $user = $this->familyUser();
        $workspace = $user->ensureWorkspace();
        $this->actingAs($user);

        $this->post('/tasks', [
            'title' => 'Refill lisinopril',
            'due_date' => now()->subDay()->toDateString(),
        ])->assertRedirect();

        $task = $workspace->tasks()->first();
        $this->assertSame('Medication', $task->category, 'The keyword rules classify the title.');
        $this->assertSame('Overdue', $task->dueStatus());

        $this->put("/tasks/{$task->id}", [
            'title' => 'Refill lisinopril (2 bottles)',
            'due_date' => now()->toDateString(),
            'category' => 'Medication',
            'notes' => 'Pharmacy closes at 5.',
            'status' => 'open',
        ])->assertRedirect('/tasks');

        $this->assertSame('Due today', $task->fresh()->dueStatus());

        $this->post("/tasks/{$task->id}/done")->assertRedirect();
        $this->assertSame('done', $task->fresh()->status);
        $this->assertSame('Done', $task->fresh()->dueStatus());

        $this->delete("/tasks/{$task->id}")->assertRedirect('/tasks');
        $this->assertSame(0, $workspace->tasks()->count());
    }

    public function test_titles_are_classified_from_the_keyword_rules(): void
    {
        foreach ([
            'Refill lisinopril' => 'Medication',
            'Doctor appointment' => 'Appointment',
            'Do the laundry' => 'Household',
            'Pay the utility bills' => 'Household',
            'Check-in with Mum' => 'Emotional support',
            'Fix the garden gate' => null,
        ] as $title => $expected) {
            $this->assertSame($expected, Task::classify($title), "Title '{$title}' should classify as {$expected}.");
        }
    }

    public function test_due_status_follows_the_documented_rule_table(): void
    {
        $workspace = $this->familyUser()->ensureWorkspace();

        $make = function (string $status, ?string $due) use ($workspace): Task {
            return Task::create([
                'workspace_id' => $workspace->id,
                'title' => 'Status check',
                'status' => $status,
                'due_date' => $due,
            ]);
        };

        $this->assertSame('Done', $make('done', now()->subWeek()->toDateString())->dueStatus());
        $this->assertSame('Overdue', $make('open', now()->subDay()->toDateString())->dueStatus());
        $this->assertSame('Due today', $make('open', now()->toDateString())->dueStatus());
        $this->assertSame('Upcoming', $make('open', now()->addDays(3)->toDateString())->dueStatus());
        $this->assertSame('No due date', $make('open', null)->dueStatus());
    }

    public function test_the_next_action_is_the_highest_scoring_open_task(): void
    {
        $workspace = $this->familyUser()->ensureWorkspace();

        // overdue(10) + medication(4) + unassigned(0) = 14
        $medication = Task::create([
            'workspace_id' => $workspace->id,
            'title' => 'Refill lisinopril',
            'category' => 'Medication',
            'due_date' => now()->subDays(2)->toDateString(),
        ]);
        // overdue(10) + finances(2) + assigned(1) = 13
        Task::create([
            'workspace_id' => $workspace->id,
            'title' => 'Pay the utility bills',
            'category' => 'Finances',
            'due_date' => now()->subDay()->toDateString(),
            'assigned_helper_id' => Helper::create([
                'workspace_id' => $workspace->id,
                'name' => 'Maya',
                'role' => 'daughter',
            ])->id,
        ]);
        // due today(5) + appointment(3) + assigned(1) = 9
        Task::create([
            'workspace_id' => $workspace->id,
            'title' => 'Cardiology follow-up',
            'category' => 'Appointment',
            'due_date' => now()->toDateString(),
            'assigned_helper_id' => $workspace->helpers()->first()->id,
        ]);

        $next = $workspace->nextAction();

        $this->assertSame($medication->id, $next->id);
        $this->assertSame('Overdue', $next->dueStatus());
    }

    public function test_equal_scores_fall_back_to_the_earliest_due_date(): void
    {
        $workspace = $this->familyUser()->ensureWorkspace();

        $earlier = Task::create([
            'workspace_id' => $workspace->id,
            'title' => 'Refill lisinopril',
            'category' => 'Medication',
            'due_date' => now()->subDays(3)->toDateString(),
        ]);
        Task::create([
            'workspace_id' => $workspace->id,
            'title' => 'Refill blood pressure pills',
            'category' => 'Medication',
            'due_date' => now()->subDay()->toDateString(),
        ]);

        $this->assertSame($earlier->id, $workspace->nextAction()->id);
    }

    public function test_there_is_no_next_action_when_nothing_is_open(): void
    {
        $user = $this->familyUser();
        $workspace = $user->ensureWorkspace();

        Task::create([
            'workspace_id' => $workspace->id,
            'title' => 'Refill lisinopril',
            'category' => 'Medication',
            'due_date' => now()->toDateString(),
        ]);

        $this->assertNotNull($workspace->nextAction());

        // Resolving the loop marks the task done; no new task is created.
        $this->actingAs($user);
        $this->post("/tasks/{$workspace->tasks()->first()->id}/done")->assertRedirect();

        $this->assertNull($workspace->nextAction());
        $this->assertSame(1, $workspace->tasks()->count());

        $this->get('/dashboard')->assertOk()->assertSee('No next action yet');
    }

    public function test_the_free_plan_caps_tasks_and_the_paid_plan_removes_the_cap(): void
    {
        $user = $this->familyUser();
        $workspace = $user->ensureWorkspace();
        $this->actingAs($user);

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/tasks', [
                'title' => "Care task {$i}",
                'due_date' => now()->addDays($i)->toDateString(),
            ])->assertRedirect();
        }

        $response = $this->post('/tasks', [
            'title' => 'Sixth task',
            'due_date' => now()->toDateString(),
        ]);

        $response->assertSessionHas('error');
        $this->assertSame(5, $workspace->tasks()->count());

        CareloopSubscription::updateOrCreate(
            ['user_id' => $user->id],
            ['plan' => 'family', 'status' => 'active']
        );

        $this->post('/tasks', [
            'title' => 'Sixth task',
            'due_date' => now()->toDateString(),
        ])->assertRedirect();

        $this->assertSame(6, $workspace->tasks()->count());
    }

    public function test_helpers_can_be_added_and_assigned_to_tasks(): void
    {
        $user = $this->familyUser();
        $workspace = $user->ensureWorkspace();
        $this->actingAs($user);

        $helper = Helper::create([
            'workspace_id' => $workspace->id,
            'name' => 'Sarah',
            'role' => 'daughter',
        ]);

        $task = Task::create([
            'workspace_id' => $workspace->id,
            'title' => 'Grocery run',
            'category' => 'Household',
            'due_date' => now()->toDateString(),
        ]);

        $task->update(['assigned_helper_id' => $helper->id]);

        $this->assertSame($helper->id, $task->fresh()->assigned_helper_id);

        $this->get('/tasks')->assertOk()->assertSee('assigned to Sarah');
        $this->get('/dashboard')->assertOk()->assertSee('Sarah');
    }

    public function test_medications_and_appointments_are_tracked_with_due_dates(): void
    {
        $user = $this->familyUser();
        $workspace = $user->ensureWorkspace();
        $this->actingAs($user);

        $this->post('/medications', [
            'medication_name' => 'Lisinopril',
            'dose' => '10 mg',
            'frequency' => 'daily',
            'refill_due_date' => now()->subDay()->toDateString(),
        ])->assertRedirect();

        $this->post('/appointments', [
            'provider' => 'Dr. Okafor',
            'date' => now()->addDays(2)->toDateString(),
            'time' => '14:00',
            'location' => 'City Clinic',
        ])->assertRedirect();

        $this->assertSame('Overdue', $workspace->medications()->first()->dueStatus());
        $this->assertSame('Upcoming', $workspace->appointments()->first()->dueStatus());

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Lisinopril')
            ->assertSee('Dr. Okafor');
    }

    public function test_care_notes_are_saved_per_workspace(): void
    {
        $user = $this->familyUser();
        $workspace = $user->ensureWorkspace();
        $this->actingAs($user);

        $this->post('/notes', ['body' => 'Slept well, took meds on time.'])->assertRedirect();

        $this->assertSame(1, $workspace->notes()->count());
        $this->get('/notes')->assertOk()->assertSee('Slept well, took meds on time');
    }

    public function test_settings_update_the_workspace_and_parent_profile(): void
    {
        $user = $this->familyUser();
        $this->actingAs($user);

        $this->put('/settings', [
            'name' => 'June Alvarez-Rivera',
            'parent_name' => 'Elena Alvarez',
            'workspace_name' => 'Alvarez care loop',
        ])->assertRedirect('/settings');

        $workspace = $user->workspace;

        $this->assertSame('Elena Alvarez', $workspace->parent_name);
        $this->assertSame('Alvarez care loop', $workspace->workspace_name);
        $this->assertSame('June Alvarez-Rivera', $user->fresh()->name);

        $this->get('/settings')->assertOk()->assertSee('Elena Alvarez');
    }

    public function test_sign_in_is_blocked_until_workos_credentials_are_configured(): void
    {
        $this->get('/auth/start')->assertRedirect('/login');

        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign-in is not configured yet');
    }

    public function test_sign_in_starts_the_workos_authkit_flow_when_credentials_are_present(): void
    {
        config(['workos.client_id' => 'client_albert_pass_real']);
        config(['workos.api_key' => 'api_key_albert_pass_real']);

        $response = $this->get('/auth/start');

        $location = $response->headers->get('Location');

        $this->assertStringContainsString('workos.com', $location);
        $this->assertStringContainsString('client_albert_pass_real', $location);
        $this->assertStringContainsString(rawurlencode('http://localhost/authenticate'), $location);
    }

    public function test_billing_shows_careloop_plans_and_reports_when_stripe_is_not_configured(): void
    {
        $user = $this->familyUser();
        $this->actingAs($user);

        $response = $this->get('/billing');

        $response->assertOk();
        $response->assertSee('Family Plan');
        $response->assertSee('$12/mo');
        $response->assertSee('Setup Plan');
        $response->assertSee('$99 one-time');
        $response->assertSee('Billing is not set up yet');
        $response->assertSee('disabled');

        // Placeholder keys must not reach Stripe.
        $this->post('/billing/subscribe', ['plan' => 'family'])
            ->assertRedirect('/billing')
            ->assertSessionHas('error');

        $this->assertSame(0, CashierSubscription::count());
    }

    public function test_plan_status_is_mirrored_from_the_stripe_subscription_and_webhooks(): void
    {
        config(['services.stripe.price_family' => 'price_careloop_family']);

        $user = $this->familyUser();
        $user->update(['stripe_id' => 'cus_careloop_test']);

        CashierSubscription::create([
            'user_id' => $user->id,
            'type' => 'default',
            'stripe_id' => 'sub_careloop_test',
            'stripe_price' => 'price_careloop_family',
            'stripe_status' => 'active',
            'quantity' => 1,
        ]);

        $plan = CareloopSubscription::syncForUser($user);

        $this->assertSame('family', $plan->plan);
        $this->assertSame('active', $plan->status);
        $this->assertTrue($user->isPaid());

        // The real Stripe endpoint Cashier registers (POST /stripe/webhook).
        // No signature is checked because STRIPE_WEBHOOK_SECRET is unset here.
        $response = $this->json('POST', '/stripe/webhook', [
            'type' => 'customer.subscription.updated',
            'data' => [
                'object' => [
                    'id' => 'sub_careloop_test',
                    'customer' => 'cus_careloop_test',
                    'status' => 'canceled',
                    'canceled_at' => 1760000000,
                    'items' => [
                        'data' => [
                            [
                                'id' => 'si_careloop_test',
                                'quantity' => 1,
                                'price' => [
                                    'id' => 'price_careloop_family',
                                    'product' => 'prod_careloop_family',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $response->assertOk();

        $plan = CareloopSubscription::where('user_id', $user->id)->first();

        $this->assertSame('canceled', $plan->status);
        $this->assertFalse($user->fresh()->isPaid());
    }

    public function test_one_households_care_records_are_never_visible_to_another(): void
    {
        $owner = $this->familyUser('Owner Person', 'owner@example.com');
        $other = $this->familyUser('Someone Else', 'other@example.com');

        $task = Task::create([
            'workspace_id' => $owner->ensureWorkspace()->id,
            'title' => 'Private care task',
            'category' => 'Medication',
            'due_date' => now()->toDateString(),
        ]);

        $this->actingAs($other);

        $this->get("/tasks/{$task->id}")->assertNotFound();
        $this->post("/tasks/{$task->id}/done")->assertNotFound();
        $this->delete("/tasks/{$task->id}")->assertNotFound();
        $this->get('/tasks')->assertOk()->assertDontSee('Private care task');

        $this->assertSame(1, Task::where('title', 'Private care task')->count());
    }

    public function test_care_summary_follows_the_stated_rule_and_paid_plans_get_the_full_export(): void
    {
        $user = $this->familyUser();
        $workspace = $user->ensureWorkspace();

        $workspace->update(['parent_name' => 'June']);

        Task::create(['workspace_id' => $workspace->id, 'title' => 'Refill lisinopril', 'category' => 'Medication', 'due_date' => now()->subDay()->toDateString()]);
        Task::create(['workspace_id' => $workspace->id, 'title' => 'Cardiology follow-up', 'category' => 'Appointment', 'due_date' => now()->toDateString()]);
        Task::create(['workspace_id' => $workspace->id, 'title' => 'Grocery run', 'category' => 'Household', 'due_date' => now()->addDays(2)->toDateString()]);
        Task::create(['workspace_id' => $workspace->id, 'title' => 'Finished task', 'status' => 'done', 'due_date' => now()->toDateString()]);

        $short = $workspace->summary(false);

        $this->assertStringContainsString('Care summary for June:', $short);
        $this->assertStringContainsString('Overdue: Refill lisinopril.', $short);
        $this->assertStringContainsString('Due today: Cardiology follow-up.', $short);
        $this->assertStringContainsString('Next action: Refill lisinopril.', $short);
        $this->assertStringContainsString('Medications', $workspace->summary(true));
        $this->assertStringContainsString('Appointments', $workspace->summary(true));
        $this->assertStringNotContainsString('Medications', $short);

        $this->actingAs($user);
        $this->get('/summary')->assertOk()->assertSee('Care summary for June:');
    }

    public function test_branding_and_database_namespace_are_app_specific(): void
    {
        $this->assertSame('CareLoop', config('theme.name'));
        $this->assertSame('#7A8B7A', config('theme.colors.primary'));
        $this->assertSame('#D9822B', config('theme.colors.accent'));
        $this->assertSame('/images/logo.svg', config('theme.logo'));
        $this->assertSame('careloop', config('factory.slug'));
        $this->assertSame('careloop', config('factory.schema'));

        foreach (['careloop_users', 'careloop_workspaces', 'careloop_helpers', 'careloop_tasks', 'careloop_medications', 'careloop_appointments', 'careloop_care_notes', 'careloop_category_keywords', 'careloop_next_action_signals', 'careloop_subscriptions'] as $table) {
            $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable($table), "{$table} should exist");
        }

        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('users'), 'CareLoop uses its own namespaced user table');
    }

    public function test_signing_in_creates_the_household_workspace(): void
    {
        $user = User::create([
            'name' => 'First family',
            'email' => 'first@example.com',
            'workos_user_id' => 'workos_first',
        ]);

        $workspace = $user->ensureWorkspace();

        $this->assertInstanceOf(Workspace::class, $workspace);
        $this->assertSame($user->id, $workspace->user_id);
        $this->assertSame('First family family', $workspace->workspace_name);
        $this->assertSame($workspace->id, $user->ensureWorkspace()->id, 'Signing in twice reuses the same workspace.');
    }
}
