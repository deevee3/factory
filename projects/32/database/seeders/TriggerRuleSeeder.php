<?php

namespace Database\Seeders;

use App\Models\Rule;
use Illuminate\Database\Seeder;

/**
 * The PRD's three trigger rules, including their keyword maps. This is the
 * only place the rule text lives, so the app and the tests read the same rows.
 */
class TriggerRuleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::rules() as $rule) {
            Rule::updateOrCreate(['trigger_type' => $rule['trigger_type']], $rule);
        }
    }

    public static function rules(): array
    {
        return [
            [
                'trigger_type' => 'broken_checkout_page',
                'rule_text' => 'Checkout page contains "Continue to payment" but does not contain "shipping cost" or "shipping options" before that button.',
                'severity' => 8,
                'active' => true,
                'keywords' => ['continue to payment', 'checkout', 'shipping'],
                'missing_signals' => ['shipping cost', 'shipping options'],
                'fix' => 'Show shipping cost above the "Continue to payment" button.',
                'why_it_matters' => 'Unexpected shipping cost causes checkout abandonment.',
                'estimated_impact' => '+5-10% checkout completion',
            ],
            [
                'trigger_type' => 'missing_mobile_cta',
                'rule_text' => 'The mobile view has no visible call to action above the fold.',
                'severity' => 6,
                'active' => true,
                'keywords' => ['mobile', 'cta', 'buy', 'sign up'],
                'missing_signals' => ['visible button above the fold'],
                'fix' => 'Move the primary call to action above the fold on mobile.',
                'why_it_matters' => 'Mobile visitors leave before they ever see the action.',
                'estimated_impact' => '+3-7% mobile click-through',
            ],
            [
                'trigger_type' => 'broken_link',
                'rule_text' => 'The linked destination answers 404.',
                'severity' => 5,
                'active' => true,
                'keywords' => ['link', '404', 'broken'],
                'missing_signals' => ['working destination'],
                'fix' => 'Replace the dead link with a live page, or remove it.',
                'why_it_matters' => 'A dead link breaks the path from interest to purchase.',
                'estimated_impact' => 'recovered link traffic',
            ],
        ];
    }
}
