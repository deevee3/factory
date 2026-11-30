<?php

namespace Tests\Feature;

use App\Models\BillingSubscription;
use App\Models\Profile;
use App\Models\Suggestion;
use App\Models\User;
use App\Support\DemoData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\TestCase;

class BillingAndPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_billing_page_shows_the_plan_and_says_when_stripe_is_not_configured(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'billing_user']);

        $response = $this->actingAs($user)->get('/billing');

        $response->assertOk();
        $response->assertSee('Upgrade to Pro — $20/mo');
        $response->assertSee('Billing is not configured in this environment');
    }

    public function test_upgrading_without_stripe_keys_reports_the_missing_configuration(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'billing_user']);

        $response = $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'pro']);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
        $this->assertStringContainsString('STRIPE_SECRET', session('error'));
        $this->assertSame('free', $user->ensureProfile()->plan);
    }

    public function test_subscribe_rejects_an_unknown_plan(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'billing_user']);

        $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'enterprise'])
            ->assertSessionHasErrors('plan');
    }

    public function test_the_stripe_webhook_sets_the_plan_and_the_import_limit_for_this_app(): void
    {
        $user = User::factory()->create([
            'workos_user_id' => 'pro_user',
            'stripe_id' => 'cus_afterthought_test',
        ]);

        DemoData::seed($user);

        // Cashier dispatches this for every Stripe webhook payload it verifies.
        WebhookReceived::dispatch([
            'type' => 'customer.subscription.updated',
            'data' => [
                'object' => [
                    'id' => 'sub_afterthought_test',
                    'customer' => 'cus_afterthought_test',
                    'status' => 'active',
                    'current_period_end' => now()->getTimestamp(),
                ],
            ],
        ]);

        $record = BillingSubscription::forUser($user);

        $this->assertSame('active', $record->status);
        $this->assertSame('pro', $record->plan);
        $this->assertSame('pro', Profile::where('user_id', $user->id)->first()->plan);
        $this->assertNull(Profile::where('user_id', $user->id)->first()->import_limit);
    }

    public function test_a_canceled_subscription_falls_back_to_the_free_plan(): void
    {
        $user = User::factory()->create([
            'workos_user_id' => 'downgraded_user',
            'stripe_id' => 'cus_downgrade_test',
        ]);

        DemoData::seed($user);

        WebhookReceived::dispatch([
            'type' => 'customer.subscription.deleted',
            'data' => ['object' => ['id' => 'sub_old', 'customer' => 'cus_downgrade_test', 'status' => 'canceled']],
        ]);

        $this->assertSame('free', BillingSubscription::forUser($user)->plan);
        $this->assertSame('free', $user->ensureProfile()->plan);
        $this->assertSame(1, $user->ensureProfile()->import_limit);
    }

    public function test_a_free_user_cannot_export_reports_but_a_pro_user_can(): void
    {
        $free = User::factory()->create(['workos_user_id' => 'free_report_user']);
        DemoData::seed($free);
        Suggestion::create([
            'user_id' => $free->id,
            'signal' => 'invoice_overdue',
            'score' => 3,
            'title' => 'Flag overdue invoice',
            'body' => 'Invoice INV-2291 is overdue.',
            'status' => 'open',
        ]);

        $response = $this->actingAs($free)->get('/reports/download');
        $response->assertRedirect('/reports');
        $response->assertSessionHas('error');

        $pro = User::factory()->create(['workos_user_id' => 'pro_report_user']);
        DemoData::seed($pro);
        Profile::where('user_id', $pro->id)->update(['plan' => 'pro', 'import_limit' => null]);
        Suggestion::create([
            'user_id' => $pro->id,
            'signal' => 'invoice_overdue',
            'score' => 3,
            'title' => 'Flag overdue invoice',
            'body' => 'Invoice INV-2291 is overdue.',
            'status' => 'accepted',
        ]);

        $download = $this->actingAs($pro)->get('/reports/download');

        $download->assertOk();
        $this->assertStringContainsString('created_at,signal,score,title,status', $download->getContent());
        $this->assertSame(1, \App\Models\Export::where('user_id', $pro->id)->count());
    }

    public function test_activity_export_is_pro_only_and_contains_the_recorded_actions(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'activity_user']);
        DemoData::seed($user);

        $suggestion = Suggestion::create([
            'user_id' => $user->id,
            'signal' => 'invoice_overdue',
            'score' => 3,
            'title' => 'Flag overdue invoice',
            'body' => 'Invoice INV-2291 is overdue.',
            'status' => 'open',
        ]);

        $this->actingAs($user)->post('/suggestions/'.$suggestion->id.'/accept');

        $blocked = $this->actingAs($user)->get('/activity/export');
        $blocked->assertRedirect('/activity');
        $blocked->assertSessionHas('error');

        Profile::where('user_id', $user->id)->update(['plan' => 'pro', 'import_limit' => null]);

        $csv = $this->actingAs($user)->get('/activity/export')->getContent();

        $this->assertStringContainsString('created_at,type,status,suggestion,payload', $csv);
        $this->assertStringContainsString('accept,done,Flag overdue invoice', $csv);
        $this->assertSame(1, \App\Models\Export::where('user_id', $user->id)->count());
    }
}
