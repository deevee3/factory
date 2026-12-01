<?php

namespace Database\Seeders;

use App\Models\BodyMap;
use App\Models\CtaMap;
use App\Models\KeywordMap;
use App\Models\PlanLimit;
use App\Models\Product;
use App\Models\RenderPath;
use App\Models\Rule;
use App\Models\VariationRule;
use Illuminate\Database\Seeder;

/**
 * Seed data ships on day one (PRD: "Explicit rules and seed data"):
 * 5 competitor winners, 5 variation rules, keyword/body/CTA maps, plan
 * limits, render-path labels, and the default Reynard's product.
 */
class AdLoopSeeder extends Seeder
{
    public function run(): void
    {
        $winners = [
            ['W1', '30-day reset', 'I tried this for 30 days', 'Before/after', 'Start today', 'Static image', 60],
            ['W2', 'Bundle reset', 'Stop guessing', '30-day checklist', 'Get the reset', 'Carousel', 62],
            ['W3', 'Morning routine reset', 'This changed my mornings', '5-minute routine', 'Try it', 'UGC-style', 71],
            ['W4', 'Work-life reset', 'I was stuck', '30-day plan', 'Join', 'Static image', 66],
            ['W5', 'Purpose reset', 'Most people miss this', '3 questions', 'Start', 'Carousel', 88],
        ];

        $sourceRule = 'Sourced from Meta Ad Library / TikTok Creative Center, 60+ days active';

        foreach ($winners as [$winnerId, $angle, $hook, $body, $cta, $format, $days]) {
            \App\Models\AdCreative::updateOrCreate(
                ['winner_id' => $winnerId, 'user_id' => null, 'ad_account_id' => null],
                [
                    'product_angle' => $angle,
                    'hook' => $hook,
                    'body' => $body,
                    'cta' => $cta,
                    'format' => $format,
                    'active_days' => $days,
                    'source_rule' => $sourceRule,
                ]
            );
        }

        $variationRules = [
            [1, 'keep', 'checklist', 'Start today', 'Checklist reset'],
            [2, 'curiosity', 'keep', 'Try it', 'Curiosity reset'],
            [3, 'keep', 'routine', 'Join', 'Routine reset'],
            [4, 'identity', 'plan', 'Get the reset', 'Plan reset'],
            [5, 'simplicity', 'questions', 'Start', 'Question reset'],
        ];

        foreach ($variationRules as [$number, $hookRule, $bodyRule, $ctaRule, $label]) {
            VariationRule::updateOrCreate(
                ['variation_number' => $number],
                ['hook_rule' => $hookRule, 'body_rule' => $bodyRule, 'cta_rule' => $ctaRule, 'preview_label' => $label]
            );
        }

        $keywordMaps = [
            ['Transformation', ['I tried this for 30 days', 'Before/after', 'This changed my mornings']],
            ['Curiosity', ['Most people miss this', 'Stop guessing', 'This is the missing step']],
            ['Identity', ['I was stuck', 'I wanted a reset', 'I needed a simple plan']],
            ['Simplicity', ['30-day checklist', '5-minute routine', '3 questions']],
            ['Habit', ['Daily reset', 'Morning routine', '30-day challenge']],
        ];

        foreach ($keywordMaps as [$type, $phrases]) {
            foreach ($phrases as $phrase) {
                KeywordMap::updateOrCreate(['hook_type' => $type, 'phrase' => $phrase], []);
            }
        }

        $bodyMaps = [
            ['Before/after', ['Before/after', 'What changed', 'What it looked like after 30 days']],
            ['Checklist', ['30-day checklist', 'Daily steps', 'Reset checklist']],
            ['Routine', ['5-minute routine', 'Daily reset', 'Morning reset']],
            ['Plan', ['30-day plan', 'Reset plan', 'Step-by-step reset']],
            ['Questions', ['3 questions', 'Ask yourself', 'Find the missing step']],
        ];

        foreach ($bodyMaps as [$type, $phrases]) {
            foreach ($phrases as $phrase) {
                BodyMap::updateOrCreate(['body_type' => $type, 'phrase' => $phrase], []);
            }
        }

        $ctaMaps = [
            ['Direct', ['Start today', 'Get the reset', 'Try it', 'Join', 'Start']],
            ['Low friction', ['See the reset', 'Get the checklist', 'Try the 30-day reset']],
        ];

        foreach ($ctaMaps as [$type, $phrases]) {
            foreach ($phrases as $phrase) {
                CtaMap::updateOrCreate(['cta_type' => $type, 'phrase' => $phrase], []);
            }
        }

        $limits = [
            ['free', 5, 1, 1],
            ['starter', 20, 3, 1],
            ['full', 100, 5, 1],
            ['sprint', 100, 5, 4],
        ];

        foreach ($limits as [$plan, $variations, $accounts, $packs]) {
            PlanLimit::updateOrCreate(['plan' => $plan], [
                'max_variations' => $variations,
                'max_ad_accounts' => $accounts,
                'max_weekly_packs' => $packs,
            ]);
        }

        $rules = [
            ['winner_selection', 'default_winner', 'W1: "I tried this for 30 days"'],
            ['winner_selection', 'selected_winner', 'If the user selects another winner, the app uses that row exactly as written'],
            ['winner_selection', 'live_scoring', 'No live scoring — the app does not calculate live ad performance'],
            ['winner_selection', 'ad_account_access', 'No ad-account access — the app does not connect to Meta, TikTok, or any ad account'],
            ['render_path', 'default_render_path', 'Hand-run / Motion Bot / vidbot — M4 Phase 1 is not verified live'],
        ];

        foreach ($rules as [$type, $key, $value]) {
            Rule::updateOrCreate(['rule_type' => $type, 'key' => $key], ['value' => $value]);
        }

        Product::updateOrCreate(
            ['name' => "Reynard's 30-Day Ruck Reset", 'user_id' => null],
            ['price' => 19.00, 'status' => 'active']
        );

        $renderPaths = [
            ['M4', 'not verified', null],
            ['Motion Bot', 'in use for the pilot', null],
            ['vidbot', 'in use for the pilot', null],
        ];

        foreach ($renderPaths as [$name, $status, $verifiedAt]) {
            RenderPath::updateOrCreate(['path_name' => $name], ['status' => $status, 'verified_at' => $verifiedAt]);
        }
    }
}
