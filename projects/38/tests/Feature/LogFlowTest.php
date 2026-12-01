<?php

namespace Tests\Feature;

use App\Models\CooldownAction;
use App\Models\Loss;
use App\Services\HangoverRules;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PRD test requirement: integration tests for log storage and retrieval, plus
 * the cooldown loop the app is built around.
 */
class LogFlowTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $plan = 'recovery'): User
    {
        return User::create([
            'workos_user_id' => 'workos_'.uniqid(),
            'email' => 'flow-'.uniqid().'@example.com',
            'display_name' => 'Flow user',
            'plan' => $plan,
        ]);
    }

    public function test_a_log_is_stored_and_the_cost_is_calculated_from_it(): void
    {
        $user = $this->user();

        $response = $this->actingAs($user)->post('/logs', [
            'loss_amount' => 120,
            'platform' => 'sports betting',
            'loss_time' => '2026-12-01 14:00',
            'hours_spent' => 3,
            'hourly_value' => 25,
            'missed_opportunity' => 50,
            'emotion' => 'anger',
        ]);

        $response->assertRedirect('/dashboard');

        $loss = Loss::where('user_id', $user->id)->first();

        $this->assertNotNull($loss);
        $this->assertSame(120.0, (float) $loss->loss_amount);
        // 120 loss + 10 sports-betting fee + 3 h x 25 hourly + 50 missed = 255.
        $this->assertSame(255.0, $loss->cost());
        $this->assertSame('No repeat-loss flag', HangoverRules::recordRiskFlag($user));
        $this->assertSame('24-hour pause + cash out + copyable commitment', HangoverRules::recommendation($loss, $user));
        $this->assertSame('pause', CooldownAction::where('loss_id', $loss->id)->first()->action_type);
    }

    public function test_the_dashboard_shows_the_calculated_cost_and_recommendation(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/logs', [
            'loss_amount' => 120,
            'platform' => 'sports betting',
            'loss_time' => '2026-12-01 14:00',
            'hours_spent' => 3,
            'hourly_value' => 25,
            'missed_opportunity' => 50,
            'emotion' => 'anger',
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('$255.00 hangover cost');
        $response->assertSee('No repeat-loss flag');
        $response->assertSee('24-hour pause + cash out + copyable commitment');
    }

    public function test_two_logs_in_seven_days_raise_the_repeat_loss_flag(): void
    {
        $user = $this->user();

        foreach ([120, 130] as $amount) {
            $this->actingAs($user)->post('/logs', [
                'loss_amount' => $amount,
                'platform' => 'sports betting',
                'loss_time' => now()->subDays(2)->format('Y-m-d H:i'),
                'hours_spent' => 3,
                'hourly_value' => 25,
                'missed_opportunity' => 50,
                'emotion' => 'anger',
            ]);
        }

        $this->assertSame('High repeat-loss risk', HangoverRules::recordRiskFlag($user));

        $dashboard = $this->actingAs($user)->get('/dashboard');
        $dashboard->assertStatus(200);
        $dashboard->assertSee('High repeat-loss risk');
        $dashboard->assertSee('24-hour pause + deposit-limit due list');
    }

    public function test_invalid_log_input_is_rejected_and_nothing_is_saved(): void
    {
        $user = $this->user();

        $response = $this->actingAs($user)->post('/logs', [
            'loss_amount' => -5,
            'platform' => '',
            'hours_spent' => 40,
            'emotion' => 'bored',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect();
        $this->assertSame(0, Loss::where('user_id', $user->id)->count());
        $this->assertSame(0, CooldownAction::where('user_id', $user->id)->count());
    }

    public function test_a_blank_hourly_value_uses_the_saved_value_then_the_25_fallback(): void
    {
        $user = $this->user();
        $user->update(['hourly_value' => 40]);

        $this->actingAs($user)->post('/logs', [
            'loss_amount' => 100,
            'platform' => 'crypto',
            'loss_time' => '2026-12-01 14:00',
            'hours_spent' => 2,
            'missed_opportunity' => 0,
            'emotion' => 'regret',
        ]);

        $this->assertSame(40.0, (float) Loss::where('user_id', $user->id)->first()->hourly_value);

        $other = $this->user();

        $this->actingAs($other)->post('/logs', [
            'loss_amount' => 100,
            'platform' => 'crypto',
            'loss_time' => '2026-12-01 14:00',
            'hours_spent' => 2,
            'emotion' => 'regret',
        ]);

        $this->assertSame(25.0, (float) Loss::where('user_id', $other->id)->first()->hourly_value);
    }

    public function test_a_free_account_gets_one_log(): void
    {
        $user = $this->user('free');

        $this->actingAs($user)->post('/logs', [
            'loss_amount' => 50,
            'platform' => 'sports betting',
            'loss_time' => '2026-12-01 14:00',
            'hours_spent' => 1,
            'emotion' => 'anger',
        ]);

        $response = $this->actingAs($user)->post('/logs', [
            'loss_amount' => 80,
            'platform' => 'crypto',
            'loss_time' => '2026-12-02 14:00',
            'hours_spent' => 2,
            'emotion' => 'fomo',
        ]);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
        $this->assertSame(1, Loss::where('user_id', $user->id)->count());
    }

    public function test_the_cooldown_page_records_and_completes_a_pause(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/logs', [
            'loss_amount' => 120,
            'platform' => 'sports betting',
            'loss_time' => '2026-12-01 14:00',
            'hours_spent' => 3,
            'hourly_value' => 25,
            'missed_opportunity' => 50,
            'emotion' => 'anger',
        ]);

        $loss = Loss::where('user_id', $user->id)->first();

        $this->actingAs($user)->post("/cooldown/{$loss->id}/action", ['action_type' => 'pause'])
            ->assertRedirect();

        $action = CooldownAction::where('loss_id', $loss->id)->first();
        $this->assertSame('pause', $action->action_type);
        $this->assertFalse($action->isCompleted());

        $this->actingAs($user)->post("/cooldown/actions/{$action->id}/complete")->assertRedirect();

        $action->refresh();
        $this->assertTrue($action->isCompleted());
        $this->assertNotNull($action->completed_at);

        $cooldown = $this->actingAs($user)->get("/cooldown/{$loss->id}");
        $cooldown->assertStatus(200);
        $cooldown->assertSee('Completed');
    }

    public function test_a_free_account_completes_only_one_pause(): void
    {
        $user = $this->user('free');

        $this->actingAs($user)->post('/logs', [
            'loss_amount' => 50,
            'platform' => 'sports betting',
            'loss_time' => '2026-12-01 14:00',
            'hours_spent' => 1,
            'emotion' => 'anger',
        ]);

        $action = CooldownAction::where('user_id', $user->id)->first();

        $this->actingAs($user)->post("/cooldown/actions/{$action->id}/complete")->assertRedirect();

        // A second log is not allowed on the free plan, so make the second
        // action directly on the same loss to test the pause limit.
        CooldownAction::create([
            'user_id' => $user->id,
            'loss_id' => $action->loss_id,
            'action_type' => 'pause',
        ]);

        $second = CooldownAction::where('user_id', $user->id)->orderBy('id', 'desc')->first();

        $response = $this->actingAs($user)->post("/cooldown/actions/{$second->id}/complete");

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
        $this->assertNull($second->completed_at);
    }

    public function test_a_user_can_update_settings_and_delete_a_log(): void
    {
        $user = $this->user();

        $this->actingAs($user)->put('/settings', [
            'display_name' => 'Marcus',
            'hourly_value' => 30,
        ])->assertRedirect('/settings');

        $user->refresh();
        $this->assertSame('Marcus', $user->display_name);
        $this->assertSame(30.0, (float) $user->hourly_value);

        $this->actingAs($user)->post('/logs', [
            'loss_amount' => 60,
            'platform' => 'stocks',
            'loss_time' => '2026-12-01 14:00',
            'hours_spent' => 2,
            'emotion' => 'fomo',
        ]);

        $loss = Loss::where('user_id', $user->id)->first();

        $this->actingAs($user)->delete("/logs/{$loss->id}")->assertRedirect('/settings');

        $this->assertSame(0, Loss::where('user_id', $user->id)->count());
        $this->assertSame(0, CooldownAction::where('loss_id', $loss->id)->count());
    }

    public function test_a_user_cannot_read_or_delete_another_user_s_log(): void
    {
        $owner = $this->user();
        $other = $this->user();

        $this->actingAs($owner)->post('/logs', [
            'loss_amount' => 70,
            'platform' => 'crypto',
            'loss_time' => '2026-12-01 14:00',
            'hours_spent' => 2,
            'emotion' => 'regret',
        ]);

        $loss = Loss::where('user_id', $owner->id)->first();

        $this->actingAs($other)->get("/cooldown/{$loss->id}")->assertStatus(404);
        $this->actingAs($other)->delete("/logs/{$loss->id}")->assertStatus(404);
        $this->assertSame(1, Loss::where('user_id', $owner->id)->count());
    }

    public function test_the_logbook_filters_by_date_platform_and_trigger(): void
    {
        $user = $this->user();

        foreach ([
            ['120', 'sports betting', 'anger', '2026-12-01 14:00'],
            ['60', 'crypto', 'regret', '2026-11-30 20:00'],
            ['40', 'stocks', 'anger', '2026-12-02 09:00'],
        ] as [$amount, $platform, $emotion, $time]) {
            $this->actingAs($user)->post('/logs', [
                'loss_amount' => $amount,
                'platform' => $platform,
                'loss_time' => $time,
                'hours_spent' => 2,
                'emotion' => $emotion,
            ]);
        }

        $all = $this->actingAs($user)->get('/logbook');
        $all->assertStatus(200);
        $all->assertSee('3 hangovers');

        $byPlatform = $this->actingAs($user)->get('/logbook?platform=crypto');
        $byPlatform->assertStatus(200);
        $byPlatform->assertSee('1 hangover');

        $byTrigger = $this->actingAs($user)->get('/logbook?emotion=anger');
        $byTrigger->assertStatus(200);
        $byTrigger->assertSee('2 hangovers');

        $byDate = $this->actingAs($user)->get('/logbook?date=2026-12-01');
        $byDate->assertStatus(200);
        $byDate->assertSee('1 hangover');
    }
}
