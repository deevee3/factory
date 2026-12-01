<?php

namespace Tests\Feature;

use App\Models\CooldownAction;
use App\Models\DepositLimit;
use App\Models\WeeklyReview;
use App\Models\Loss;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The paid pages (full logbook, deposit-limit due list, weekly review) are
 * locked for free, cancelled, or past-due accounts.
 */
class PaidPlanGatingTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $plan): User
    {
        return User::create([
            'workos_user_id' => 'workos_'.uniqid(),
            'email' => 'plan-'.uniqid().'@example.com',
            'display_name' => 'Plan user',
            'plan' => $plan,
        ]);
    }

    public function test_free_accounts_are_sent_to_billing_from_paid_pages(): void
    {
        foreach (['/logbook', '/deposit-limits', '/weekly-review'] as $path) {
            $response = $this->actingAs($this->user('free'))->get($path);

            $response->assertRedirect('/billing');
            $response->assertSessionHas('error');
        }
    }

    public function test_cancelled_accounts_are_sent_to_billing(): void
    {
        $response = $this->actingAs($this->user('cancelled'))->get('/weekly-review');

        $response->assertRedirect('/billing');
    }

    public function test_subscription_and_pilot_accounts_open_the_paid_pages(): void
    {
        foreach (['recovery', 'pilot'] as $plan) {
            $response = $this->actingAs($this->user($plan))->get('/weekly-review');

            $response->assertStatus(200);
            $response->assertSee('Weekly review');
        }
    }

    public function test_the_due_list_stores_and_settles_limits(): void
    {
        $user = $this->user('recovery');

        $dueDate = now()->addDays(4);

        $this->actingAs($user)->post('/deposit-limits', [
            'limit_amount' => 200,
            'due_date' => $dueDate->toDateString(),
        ])->assertRedirect('/deposit-limits');

        $limit = DepositLimit::where('user_id', $user->id)->first();
        $this->assertNotNull($limit);
        $this->assertSame('due', $limit->status);
        $this->assertFalse($limit->isOverdue());

        $this->actingAs($user)->post("/deposit-limits/{$limit->id}/set")->assertRedirect('/deposit-limits');

        $limit->refresh();
        $this->assertSame('set', $limit->status);

        $page = $this->actingAs($user)->get('/deposit-limits');
        $page->assertStatus(200);
        $page->assertSee('$200.00');
        $page->assertSee('Set');
    }

    public function test_overdue_limits_count_against_the_weekly_review(): void
    {
        $user = $this->user('recovery');

        $this->actingAs($user)->post('/deposit-limits', [
            'limit_amount' => 150,
            'due_date' => now()->subDays(2)->toDateString(),
        ]);

        $this->actingAs($user)->post('/deposit-limits', [
            'limit_amount' => 300,
            'due_date' => now()->addDays(3)->toDateString(),
        ]);

        $this->actingAs($user)->get('/weekly-review')->assertStatus(200);

        $review = \App\Models\WeeklyReview::where('user_id', $user->id)->first();

        $this->assertSame(1, $review->overdue_limits);
        $this->assertSame(0.0, (float) $review->total_loss);
    }

    public function test_the_weekly_review_aggregates_this_week_s_logs_and_pauses(): void
    {
        $user = $this->user('recovery');

        foreach ([120, 80] as $amount) {
            $this->actingAs($user)->post('/logs', [
                'loss_amount' => $amount,
                'platform' => 'sports betting',
                'loss_time' => now()->format('Y-m-d H:i'),
                'hours_spent' => 2,
                'hourly_value' => 25,
                'missed_opportunity' => 10,
                'emotion' => 'anger',
            ]);
        }

        // Logging a hangover stores the boundary action the cooldown page shows.
        $action = CooldownAction::where('user_id', $user->id)->orderBy('id')->first();
        $this->assertNotNull($action);

        $this->actingAs($user)->post("/cooldown/actions/{$action->id}/complete")
            ->assertRedirect("/cooldown/{$action->loss_id}");

        $page = $this->actingAs($user)->get('/weekly-review');
        $page->assertStatus(200);
        $page->assertSee('$200.00 lost this week');
        $page->assertSee('anger');
        $page->assertSee('Completed pauses');

        $review = WeeklyReview::where('user_id', $user->id)->first();
        $this->assertSame(200.0, (float) $review->total_loss);
        $this->assertSame(1, $review->completed_pauses);
        $this->assertSame(0, $review->overdue_limits);
    }
}
