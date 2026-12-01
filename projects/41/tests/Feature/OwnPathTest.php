<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\KeywordRule;
use App\Models\Plan;
use App\Models\ProgressReview;
use App\Models\User;
use Database\Seeders\OwnPathSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\TestCase;

class OwnPathTest extends TestCase
{
    use RefreshDatabase;

    protected function user(bool $paid = false): User
    {
        return User::create([
            'name' => 'Marcus',
            'email' => 'marcus@example.com',
            'workos_id' => 'workos_user_1',
            'paid_access' => $paid,
        ]);
    }

    protected function expense(User $user, string $name, int $cost, string $keyword): Expense
    {
        return Expense::create([
            'user_id' => $user->id,
            'expense_name' => $name,
            'monthly_cost' => $cost,
            'keyword' => $keyword,
            'equity_share' => KeywordRule::for($keyword)->equity_share,
            'next_action' => KeywordRule::for($keyword)->next_action,
            'active' => true,
        ]);
    }

    public function test_landing_page_shows_the_ownpath_brand_and_the_seed_examples(): void
    {
        $this->seed(OwnPathSeeder::class);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('OwnPath');
        $response->assertSee('Rent');
        $response->assertSee('$1,200');
    }

    public function test_a_guest_can_use_the_calculator_and_get_the_prd_estimate(): void
    {
        $this->seed(OwnPathSeeder::class);

        $response = $this->post('/calculator', [
            'expense_name' => 'Rent',
            'monthly_cost' => 1200,
            'keyword' => 'rent',
        ]);

        $response->assertOk();
        $response->assertSee('1,440'); // 1200 × 12 × 10%
        $response->assertSee('Ask landlord about rent-to-own');
    }

    public function test_guests_are_redirected_to_sign_in_for_every_signed_in_page(): void
    {
        foreach (['/dashboard', '/expenses', '/plans', '/settings', '/billing'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_sign_in_starts_the_shared_albert_pass_workos_flow(): void
    {
        $this->seed(OwnPathSeeder::class);

        $this->get('/login')->assertOk()->assertSee('Albert Pass');

        // Albert Pass is shared: this app supplies only its own client ID and
        // its own registered redirect URL.
        config(['workos.client_id' => 'client_01AlbertPass', 'workos.api_key' => 'sk_workos_test_key_123']);
        config(['workos.redirect_url' => 'http://localhost:8000/authenticate']);

        $start = $this->get('/auth/start');
        $start->assertRedirect();
        $location = $start->headers->get('Location');
        self::assertStringContainsString('https://api.workos.com/user_management/authorize', $location, 'sign-in must go to WorkOS AuthKit');
        self::assertStringContainsString('client_id=client_01AlbertPass', $location, 'the shared Albert Pass client ID must be used');
        self::assertStringContainsString('redirect_uri=http%3A%2F%2Flocalhost%3A8000%2Fauthenticate', $location, 'this app must register its own callback URL');

        // Placeholder credentials are not credentials: the user gets a clear
        // message instead of a WorkOS error page.
        config(['workos.client_id' => 'albert_pass_client_id_placeholder', 'workos.api_key' => '<redacted>']);

        $this->get('/auth/start')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Sign-in is not configured yet');

        // Without a WorkOS code the callback sends the user back to sign-in.
        $this->get('/authenticate')->assertRedirect('/login');
    }

    public function test_keyword_rules_match_the_prd_equity_shares_and_next_actions(): void
    {
        $this->seed(OwnPathSeeder::class);

        $expected = [
            'rent' => [10, 'Ask landlord about rent-to-own, shared equity, or lease-to-buy options.'],
            'apartment' => [10, 'Ask landlord about rent-to-own, shared equity, or lease-to-buy options.'],
            'lease' => [10, 'Ask landlord about rent-to-own, shared equity, or lease-to-buy options.'],
            'car' => [15, 'Ask dealer about lease-to-buy, buyout, or resale options.'],
            'vehicle' => [15, 'Ask dealer about lease-to-buy, buyout, or resale options.'],
            'software' => [20, 'Switch to a one-time license, open-source alternative, or owned tool.'],
            'subscription' => [20, 'Switch to a one-time license, open-source alternative, or owned tool.'],
            'SaaS' => [20, 'Switch to a one-time license, open-source alternative, or owned tool.'],
            'streaming' => [5, 'Buy one owned media item, library card, or physical copy.'],
            'music' => [5, 'Buy one owned media item, library card, or physical copy.'],
            'equipment' => [25, 'Buy used equipment or join a tool-sharing group.'],
            'tool' => [25, 'Buy used equipment or join a tool-sharing group.'],
            'rental' => [25, 'Buy used equipment or join a tool-sharing group.'],
            'dog food' => [10, 'Identify one recurring expense and ask for a buyout, resale, or shared-ownership option.'],
        ];

        foreach ($expected as $keyword => [$share, $action]) {
            $rule = KeywordRule::for($keyword);

            self::assertSame($share, $rule->equity_share, "keyword [{$keyword}] equity_share");
            self::assertSame($action, $rule->next_action, "keyword [{$keyword}] next_action");
        }
    }

    public function test_a_signed_in_user_can_add_an_expense_and_see_the_calculated_score(): void
    {
        $this->seed(OwnPathSeeder::class);
        $user = $this->user();

        $response = $this->actingAs($user)->post('/expenses', [
            'expense_name' => 'Rent',
            'monthly_cost' => 1200,
            'keyword' => 'rent',
        ]);

        $expense = Expense::where('user_id', $user->id)->first();

        self::assertNotNull($expense, 'the expense was not stored');
        self::assertSame(10, (int) $expense->equity_share);
        self::assertSame(1440.0, $expense->estimated_equity());
        self::assertSame(70, $expense->estimated_score());

        $response->assertRedirect('/expenses');
        $this->get('/expenses')->assertOk()->assertSee('Ask landlord about rent-to-own');
    }

    public function test_a_user_can_edit_and_soft_delete_an_expense(): void
    {
        $this->seed(OwnPathSeeder::class);
        $user = $this->user();
        $expense = $this->expense($user, 'Car lease', 450, 'car');

        $this->actingAs($user)->put("/expenses/{$expense->id}", [
            'expense_name' => 'Car lease',
            'monthly_cost' => 500,
            'keyword' => 'car',
        ])->assertRedirect('/expenses');

        $expense->refresh();
        self::assertSame(500, (int) $expense->monthly_cost);
        self::assertSame(900.0, $expense->estimated_equity()); // 500 × 12 × 15%

        $this->actingAs($user)->delete("/expenses/{$expense->id}")->assertRedirect('/expenses');

        $expense->refresh();
        self::assertFalse((bool) $expense->active);

        $this->get('/expenses')->assertOk()->assertSee('Car lease'); // kept, marked inactive
        $this->get('/dashboard')->assertOk()->assertDontSee('Car lease');
    }

    public function test_generating_a_plan_stores_the_estimate_and_the_seed_checklist(): void
    {
        $this->seed(OwnPathSeeder::class);
        $user = $this->user();
        $expense = $this->expense($user, 'Car lease', 450, 'car');

        $this->actingAs($user)->post('/plans', ['expense_id' => $expense->id])
            ->assertRedirect('/plans/1');

        $plan = Plan::where('user_id', $user->id)->first();

        self::assertNotNull($plan, 'no plan was generated');
        self::assertSame(810.0, (float) $plan->estimated_equity); // 450 × 12 × 15%
        self::assertSame(75, (int) $plan->ownership_score);       // min(100, 12×5 + 15)
        self::assertSame('Ask dealer about lease-to-buy, buyout, or resale options.', $plan->next_action);
        self::assertSame(
            ['Ask dealer', 'Request buyout price', 'Compare resale value', 'Schedule inspection'],
            $plan->actions->pluck('action_name')->all()
        );

        // The plan page itself renders the estimate, the score, and the checklist.
        $this->actingAs($user)->get('/plans/1')
            ->assertOk()
            ->assertSee('Plan: Car lease')
            ->assertSee('$810')
            ->assertSee('Ask dealer about lease-to-buy, buyout, or resale options.')
            ->assertSee('Checklist');

        // The dashboard shows the PRD elements: score, progress bar, expenses, next action, plan status.
        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Ownership score')
            ->assertSee('Car lease')
            ->assertSee('Next action')
            ->assertSee('Plan status');
    }

    public function test_marking_actions_done_raises_the_progress_score(): void
    {
        $this->seed(OwnPathSeeder::class);
        $paidUser = $this->user(true);
        $expense = $this->expense($paidUser, 'Equipment rental', 120, 'equipment');
        $this->actingAs($paidUser)->post('/plans', ['expense_id' => $expense->id]);

        $plan = Plan::first();
        self::assertSame(0, $plan->progressScore());

        $action = $plan->actions->first();
        $this->actingAs($paidUser)->post("/plans/{$plan->id}/actions/{$action->id}")->assertRedirect("/plans/{$plan->id}");

        $plan->refresh();
        self::assertTrue((bool) $plan->actions->first()->done);
        self::assertNotNull($plan->actions->first()->completed_at);
        self::assertSame(11, $plan->progressScore()); // 1 of 4 steps: 1×5 + 25%×0.25×100 = 11.25 → 11
    }

    public function test_a_free_user_cannot_check_off_checklist_steps(): void
    {
        $this->seed(OwnPathSeeder::class);
        $user = $this->user(false);
        $expense = $this->expense($user, 'Equipment rental', 120, 'equipment');
        $this->actingAs($user)->post('/plans', ['expense_id' => $expense->id]);

        $plan = Plan::first();
        $action = $plan->actions->first();

        $this->actingAs($user)
            ->post("/plans/{$plan->id}/actions/{$action->id}")
            ->assertRedirect('/billing');

        self::assertFalse((bool) $plan->actions()->first()->done);
    }

    public function test_a_free_user_is_shown_the_locked_plan_and_cannot_add_a_review(): void
    {
        $this->seed(OwnPathSeeder::class);
        $user = $this->user(false);
        $expense = $this->expense($user, 'Software subscription', 30, 'software');
        $this->actingAs($user)->post('/plans', ['expense_id' => $expense->id]);

        $plan = Plan::first();

        $this->actingAs($user)->get("/plans/{$plan->id}")->assertOk()->assertSee('Ownership Plan unlocks');

        $this->actingAs($user)
            ->post("/plans/{$plan->id}/progress", ['month_number' => 1, 'notes' => 'called the dealer'])
            ->assertRedirect('/billing');

        self::assertSame(0, ProgressReview::count());
    }

    public function test_a_paid_user_can_record_a_monthly_review_with_a_score_snapshot(): void
    {
        $this->seed(OwnPathSeeder::class);
        $user = $this->user(true);
        $expense = $this->expense($user, 'Streaming', 15, 'streaming');
        $this->actingAs($user)->post('/plans', ['expense_id' => $expense->id]);

        $plan = Plan::first();
        foreach ($plan->actions as $action) {
            $this->actingAs($user)->post("/plans/{$plan->id}/actions/{$action->id}");
        }

        $this->actingAs($user)
            ->post("/plans/{$plan->id}/progress", ['month_number' => 3, 'notes' => 'Bought one owned media item.'])
            ->assertRedirect("/plans/{$plan->id}/progress");

        $review = ProgressReview::first();
        self::assertNotNull($review);
        self::assertSame(3, (int) $review->month_number);
        self::assertSame($plan->progressScore(), (int) $review->score_snapshot); // 4×5 + 5 = 25

        $this->get('/dashboard')->assertOk()->assertSee('Latest review')->assertSee('month 3')->assertSee('Bought one owned media item.');
        $this->get("/plans/{$plan->id}/progress")
            ->assertOk()
            ->assertSee('Progress score')
            ->assertSee('4 of 4')
            ->assertSee('month 3')
            ->assertSee('Bought one owned media item.');
    }

    public function test_billing_shows_the_ownership_plan_price_and_honest_setup_state(): void
    {
        $this->seed(OwnPathSeeder::class);
        $user = $this->user();

        $this->actingAs($user)->get('/billing')
            ->assertOk()
            ->assertSee('$29')
            ->assertSee('Billing is not set up yet');
    }

    public function test_a_stripe_payment_intent_webhook_grants_paid_access(): void
    {
        $this->seed(OwnPathSeeder::class);
        $user = $this->user(false);

        WebhookReceived::dispatch([
            'type' => 'payment_intent.succeeded',
            'data' => ['object' => [
                'id' => 'pi_123',
                'metadata' => ['ownpath_user_id' => (string) $user->id],
            ]],
        ]);

        self::assertTrue((bool) $user->refresh()->paid_access);
    }

    public function test_a_failed_payment_leaves_the_free_features_available(): void
    {
        $this->seed(OwnPathSeeder::class);
        $user = $this->user(false);

        // Stripe is configured here only so the page renders the checkout UI;
        // no request is made to Stripe.
        config(['services.stripe.key' => 'pk_test_configured', 'services.stripe.secret' => 'sk_test_configured']);

        WebhookReceived::dispatch([
            'type' => 'payment_intent.payment_failed',
            'data' => ['object' => [
                'id' => 'pi_456',
                'metadata' => ['ownpath_user_id' => (string) $user->id],
            ]],
        ]);

        self::assertFalse((bool) $user->refresh()->paid_access);

        $this->actingAs($user)->get('/billing')->assertOk()->assertSee('Retry checkout');
    }

    public function test_settings_shows_account_expenses_and_billing_status(): void
    {
        $this->seed(OwnPathSeeder::class);
        $user = $this->user(true);
        $this->expense($user, 'Rent', 1200, 'rent');

        $this->actingAs($user)->get('/settings')
            ->assertOk()
            ->assertSee('marcus@example.com')
            ->assertSee('Rent')
            ->assertSee('Paid');

        $this->actingAs($user)->put('/settings', ['name' => 'Marcus A.'])
            ->assertRedirect('/settings');

        self::assertSame('Marcus A.', $user->refresh()->name);
    }

    public function test_every_prd_page_resolves_to_a_route(): void
    {
        foreach (['home', 'login', 'auth.start', 'auth.callback', 'logout', 'dashboard', 'expenses', 'plans', 'settings', 'billing'] as $name) {
            self::assertNotNull(route($name), "route [{$name}] is missing");
        }

        // Routes that take a plan id are checked with a placeholder id.
        self::assertNotNull(route('plan', 1), 'route [plan] is missing');
        self::assertNotNull(route('progress', 1), 'route [progress] is missing');
        self::assertNotNull(route('progress.store', 1), 'route [progress.store] is missing');
        self::assertNotNull(route('plan.action', [1, 1]), 'route [plan.action] is missing');
        self::assertNotNull(route('expenses.update', 1), 'route [expenses.update] is missing');
        self::assertNotNull(route('expenses.delete', 1), 'route [expenses.delete] is missing');
    }
}
