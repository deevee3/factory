<?php

namespace Tests\Unit;

use App\Models\Loss;
use App\Models\PlatformFee;
use App\Models\Rule;
use App\Models\User;
use App\Services\HangoverRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PRD test requirement: tests for the cost calculation rules. Fees and cooldown
 * rules are read from the seeded tables, so these exercise the rules the app
 * actually applies.
 */
class HangoverRulesTest extends TestCase
{
    use RefreshDatabase;

    private function user(?float $hourlyValue = null, string $plan = 'free'): User
    {
        return User::create([
            'workos_user_id' => 'workos_'.uniqid(),
            'email' => 'rules-'.uniqid().'@example.com',
            'display_name' => 'Rules user',
            'plan' => $plan,
            'hourly_value' => $hourlyValue,
        ]);
    }

    private function loss(
        User $user,
        float $amount,
        string $platform,
        float $hours,
        ?float $hourly,
        float $missed,
        string $emotion,
        ?string $when = null
    ): Loss {
        return Loss::create([
            'user_id' => $user->id,
            'loss_amount' => $amount,
            'platform' => $platform,
            'loss_time' => $when ?? now(),
            'hours_spent' => $hours,
            'hourly_value' => HangoverRules::resolveHourlyValue($hourly, $user),
            'missed_opportunity' => $missed,
            'emotion' => $emotion,
        ]);
    }

    public function test_the_marcus_seed_data_costs_255_with_the_stored_formula(): void
    {
        $marcus = User::where('email', HangoverRules::SAMPLE_USER_EMAIL)->first();
        $loss = $marcus->latestLoss();

        $this->assertSame(120.0, (float) $loss->loss_amount);
        $this->assertSame(25.0, (float) $loss->hourly_value);
        $this->assertSame(255.0, $loss->cost());
        $this->assertSame([
            'loss_amount' => 120.0,
            'platform_fee' => 10.0,
            'time_cost' => 75.0,
            'missed_opportunity' => 50.0,
        ], HangoverRules::costBreakdown($loss));
    }

    public function test_platform_fee_comes_from_the_stored_fee_table(): void
    {
        $this->assertSame(10.0, PlatformFee::feeFor('sports betting'));
        $this->assertSame(5.0, PlatformFee::feeFor('crypto'));
        $this->assertSame(2.0, PlatformFee::feeFor('stocks'));
        $this->assertSame(3.0, PlatformFee::feeFor('options'));
        // A platform with no stored fee contributes nothing.
        $this->assertSame(0.0, PlatformFee::feeFor('horse racing'));
    }

    public function test_hourly_value_falls_back_to_the_saved_value_then_25(): void
    {
        $this->assertSame(60.0, HangoverRules::resolveHourlyValue(60.0, $this->user(null)));
        $this->assertSame(40.0, HangoverRules::resolveHourlyValue(null, $this->user(40.0)));
        $this->assertSame(25.0, HangoverRules::resolveHourlyValue(null, $this->user(null)));
    }

    public function test_two_losses_in_seven_days_flag_repeat_loss_risk(): void
    {
        $user = $this->user();

        $this->assertSame('No repeat-loss flag', HangoverRules::recordRiskFlag($user));

        $this->loss($user, 40, 'crypto', 1, null, 0, 'anger', now()->subDays(3));
        $this->assertSame('No repeat-loss flag', HangoverRules::recordRiskFlag($user));

        $this->loss($user, 50, 'sports betting', 2, null, 0, 'regret', now()->subDay());
        $this->assertSame('High repeat-loss risk', HangoverRules::recordRiskFlag($user));
    }

    public function test_losses_older_than_seven_days_do_not_count(): void
    {
        $user = $this->user();

        $this->loss($user, 40, 'crypto', 1, null, 0, 'anger', now()->subDays(12));
        $this->loss($user, 50, 'crypto', 1, null, 0, 'anger', now()->subDays(10));

        $this->assertSame('No repeat-loss flag', HangoverRules::recordRiskFlag($user));
    }

    public function test_big_loss_with_repeat_risk_uses_the_priority_rule(): void
    {
        $user = $this->user();

        $this->loss($user, 120, 'sports betting', 3, 25, 50, 'anger', now()->subDays(2));
        $loss = $this->loss($user, 130, 'crypto', 4, 30, 20, 'fomo');

        $this->assertSame('High repeat-loss risk', HangoverRules::recordRiskFlag($user));
        $this->assertSame('24-hour pause + deposit-limit due list', HangoverRules::recommendation($loss, $user));
        $this->assertSame('deposit_limit', HangoverRules::primaryAction('24-hour pause + deposit-limit due list'));
    }

    public function test_a_loss_under_the_threshold_uses_the_emotion_rule(): void
    {
        $user = $this->user();

        $this->loss($user, 120, 'sports betting', 3, 25, 50, 'anger', now()->subDays(2));
        $loss = $this->loss($user, 90, 'crypto', 2, 20, 0, 'fomo');

        $this->assertSame('High repeat-loss risk', HangoverRules::recordRiskFlag($user));
        $this->assertSame('24-hour pause + no new platform + copyable commitment', HangoverRules::recommendation($loss, $user));
    }

    public function test_a_stored_rule_exists_for_every_emotion(): void
    {
        $user = $this->user();

        $expected = [
            'anger' => '24-hour pause + cash out + copyable commitment',
            'regret' => 'deposit-limit due list + 24-hour pause',
            'fomo' => '24-hour pause + no new platform + copyable commitment',
            'revenge_trade' => '24-hour pause + log next trigger + copyable commitment',
        ];

        foreach ($expected as $emotion => $recommendation) {
            $loss = $this->loss($user, 10, 'stocks', 1, 25, 0, $emotion);

            $this->assertSame($recommendation, HangoverRules::recommendation($loss, $user));
        }

        $this->assertSame(count($expected), Rule::where('rule_type', 'cooldown_action')->count());
    }
}
