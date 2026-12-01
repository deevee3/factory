<?php

namespace App\Services;

use App\Models\Loss;
use App\Models\PlatformFee;
use App\Models\RiskFlag;
use App\Models\Rule;
use App\Models\User;

/**
 * The rules from the PRD, read from the database (hangover_rules and
 * hangover_platform_fees) rather than hard-coded in the pages.
 *
 * Cost = loss amount + platform fee + hours spent x hourly value
 *        + missed opportunity estimate.
 * Risk = 2 or more logged losses for the signed-in user in the last 7 days.
 * Recommendation = the priority rule when it matches, otherwise the cooldown
 * keyword map for the emotion the user logged.
 */
class HangoverRules
{
    public const DEFAULT_HOURLY_VALUE = 25.00;
    public const DEFAULT_HIGH_RISK_LOSS_AMOUNT = 100.00;
    public const REPEAT_LOSS_WINDOW_DAYS = 7;

    // Free: one log, the current recommendation, one completed pause.
    public const FREE_LOG_LIMIT = 1;
    public const FREE_PAUSE_LIMIT = 1;

    // The seeded PRD sample the landing page shows to visitors.
    public const SAMPLE_USER_EMAIL = 'marcus@example.com';

    public const EMOTIONS = ['anger', 'regret', 'fomo', 'revenge_trade'];

    /**
     * The hourly value a log actually uses: the value entered, else the value
     * saved in the user's settings, else the $25 fallback.
     */
    public static function resolveHourlyValue(?float $entered, User $user): float
    {
        if ($entered !== null) {
            return $entered;
        }

        return $user->hourly_value !== null ? (float) $user->hourly_value : self::DEFAULT_HOURLY_VALUE;
    }

    public static function cost(Loss $loss): float
    {
        return round(
            (float) $loss->loss_amount
            + PlatformFee::feeFor($loss->platform)
            + (float) $loss->hours_spent * (float) $loss->hourly_value
            + (float) $loss->missed_opportunity,
            2
        );
    }

    /**
     * Losses logged by this user inside the repeat-loss window.
     */
    public static function repeatLossCount(User $user): int
    {
        return Loss::where('user_id', $user->id)
            ->where('loss_time', '>=', now()->subDays(self::REPEAT_LOSS_WINDOW_DAYS))
            ->count();
    }

    /**
     * Calculate the risk flag and store it in hangover_risk_flags.
     */
    public static function recordRiskFlag(User $user): string
    {
        $type = self::repeatLossCount($user) >= 2 ? 'high_repeat_loss' : 'no_repeat_loss';

        RiskFlag::updateOrCreate(
            ['user_id' => $user->id],
            ['flag_type' => $type, 'calculated_at' => now()]
        );

        return self::label($type);
    }

    public static function label(string $flagType): string
    {
        return $flagType === 'high_repeat_loss' ? 'High repeat-loss risk' : 'No repeat-loss flag';
    }

    public static function isHighRisk(User $user): bool
    {
        return self::repeatLossCount($user) >= 2;
    }

    /**
     * Priority rule first: a loss of $100 or more for a user already flagged
     * for repeat losses gets the deposit-limit recommendation. Otherwise the
     * cooldown keyword map for the logged emotion applies.
     */
    public static function recommendation(Loss $loss, User $user): string
    {
        $threshold = (float) (Rule::value('priority_threshold', 'high_risk_loss_amount')
            ?? self::DEFAULT_HIGH_RISK_LOSS_AMOUNT);

        if ((float) $loss->loss_amount >= $threshold && self::isHighRisk($user)) {
            return Rule::value('priority_action', 'high_risk')
                ?? '24-hour pause + deposit-limit due list';
        }

        return Rule::value('cooldown_action', $loss->emotion)
            ?? (Rule::value('priority_action', 'standard') ?? '24-hour pause + copyable commitment');
    }

    /**
     * The first boundary action named by a recommendation, used as the action
     * the app stores before the user picks their own.
     */
    public static function primaryAction(string $recommendation): string
    {
        if (str_contains($recommendation, 'deposit-limit')) {
            return 'deposit_limit';
        }

        if (str_contains($recommendation, 'pause')) {
            return 'pause';
        }

        if (str_contains($recommendation, 'cash out')) {
            return 'cash_out';
        }

        return 'break';
    }

    /**
     * Cost broken into the parts the PRD names, for the dashboard and cooldown
     * pages.
     */
    public static function costBreakdown(Loss $loss): array
    {
        return [
            'loss_amount' => (float) $loss->loss_amount,
            'platform_fee' => PlatformFee::feeFor($loss->platform),
            'time_cost' => round((float) $loss->hours_spent * (float) $loss->hourly_value, 2),
            'missed_opportunity' => (float) $loss->missed_opportunity,
        ];
    }
}
