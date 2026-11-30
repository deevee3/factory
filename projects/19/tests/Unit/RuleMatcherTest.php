<?php

namespace Tests\Unit;

use App\Services\RuleMatcher;
use App\Services\StripeBilling;
use Tests\TestCase;

/**
 * The rule tables seeded by the migrations (PRD "Seed rule tables ship on day
 * one") are what intake actually classifies against, so these assertions use
 * the PRD's own keyword rows and liability statements.
 */
class RuleMatcherTest extends TestCase
{
    public function test_the_deliverable_type_comes_from_the_keyword_rule(): void
    {
        $matcher = new RuleMatcher();

        $this->assertSame('Vendor contract draft', $matcher->deliverableType('Sign off the vendor contract for the data center', ''));
        $this->assertSame('Medical scan summary', $matcher->deliverableType('Read the scan summary for the clinic', ''));
        $this->assertSame('Financial advice summary', $matcher->deliverableType('Check the investment memo', ''));
        $this->assertSame('Project plan summary', $matcher->deliverableType('Approve the rollout schedule', ''));
        $this->assertSame('Compliance review summary', $matcher->deliverableType('Verify the audit evidence', ''));
    }

    public function test_the_keyword_rule_also_reads_the_draft_text(): void
    {
        $this->assertSame(
            'Medical scan summary',
            (new RuleMatcher)->deliverableType('Look at the attached material', 'Vulnerability scan results for the gateway.')
        );
    }

    public function test_text_matching_no_keyword_falls_back_to_the_default_rule(): void
    {
        // PRD deliverable_type_rules: "anything else" -> Vendor contract draft.
        $this->assertSame(
            'Vendor contract draft',
            (new RuleMatcher)->deliverableType('Notes the assistant wrote with no deliverable in them', '')
        );
    }

    public function test_a_human_accountable_risk_level_uses_the_accountability_rule(): void
    {
        $rule = (new RuleMatcher)->liabilityRule('human accountable');

        $this->assertSame('Sample human is accountable for this sample deliverable', $rule->liability_statement);
        $this->assertSame('Incident form opens and saves incident to database', $rule->incident_behavior);
    }

    public function test_an_ai_draft_only_risk_level_uses_the_no_human_sign_off_rule(): void
    {
        $rule = (new RuleMatcher)->liabilityRule('AI draft only');

        $this->assertSame('No human liability in this sample', $rule->liability_statement);
        $this->assertSame('No human sign-off', (new RuleMatcher)->humanPanel('AI draft only'));
    }

    public function test_the_human_panel_names_the_reviewer_and_their_accountability(): void
    {
        $this->assertSame(
            'Maya Chen, Operations Reviewer, Accountable',
            (new RuleMatcher)->humanPanel('human accountable', 'Maya Chen', 'Operations Reviewer')
        );

        $this->assertSame(
            'Nadia Okafor, Compliance Reviewer, Reviewed',
            (new RuleMatcher)->humanPanel('human review', 'Nadia Okafor', 'Compliance Reviewer')
        );
    }

    public function test_placeholder_keys_are_never_treated_as_configuration(): void
    {
        config([
            'services.stripe.key' => 'pk_test_your_stripe_publishable_key_here',
            'services.stripe.secret' => 'sk_test_your_stripe_secret_key_here',
        ]);

        $this->assertFalse((new StripeBilling)->isConfigured());
    }

    public function test_price_ids_come_from_the_per_app_env_config(): void
    {
        config([
            'services.stripe.price_standard' => 'price_1HooklineStandard',
            'services.stripe.price_premium' => 'price_1HooklinePremium',
            'services.stripe.price_enterprise' => 'replace_with_the_stripe_price_id_for_enterprise',
        ]);

        $billing = new StripeBilling();

        $this->assertSame('price_1HooklineStandard', $billing->priceId('standard'));
        $this->assertSame('price_1HooklinePremium', $billing->priceId('premium'));
        $this->assertNull($billing->priceId('enterprise'));
    }
}
