<?php

namespace Tests\Unit;

use App\Models\Rule;
use App\Models\Target;
use App\Models\User;
use App\Services\TriggerCheck;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TriggerCheckTest extends TestCase
{
    private function brokenCheckoutRule(): Rule
    {
        return Rule::create([
            'trigger_type' => 'broken_checkout_page',
            'rule_text' => 'Checkout page contains "Continue to payment" but does not contain "shipping cost" or "shipping options" before that button',
            'keywords' => ['continue to payment', 'checkout', 'shipping'],
            'missing_signals' => ['shipping cost', 'shipping options'],
            'fix' => 'Show shipping cost above the "Continue to payment" button.',
            'why_it_matters' => 'Unexpected shipping cost causes checkout abandonment.',
            'estimated_impact' => '+5-10% checkout completion',
            'severity' => 8,
            'active' => true,
        ]);
    }

    private function target(string $triggerType = 'broken_checkout_page'): Target
    {
        $user = User::create([
            'workos_id' => 'user_unit_'.uniqid(),
            'email' => 'unit-'.uniqid().'@example.com',
            'name' => 'Unit Tester',
        ]);

        return Target::create([
            'user_id' => $user->id,
            'url' => 'https://acmecheckout.example.com/checkout',
            'company' => 'Acme Checkout Co.',
            'recipient_name' => 'Maya',
            'recipient_email' => 'maya@acmecheckout.example.com',
            'trigger_type' => $triggerType,
        ]);
    }

    public function test_it_fires_when_the_payment_button_has_no_shipping_cost_before_it(): void
    {
        $this->brokenCheckoutRule();
        $target = $this->target();

        Http::fake([
            'acmecheckout.example.com/*' => Http::response(
                '<h1>Checkout</h1><p>Free returns</p><button>Continue to payment</button>'
            ),
        ]);

        $check = (new TriggerCheck())->run($target);

        $this->assertSame('triggered', $check->status);
        $this->assertSame('broken_checkout_page', $check->trigger_type);
        $this->assertSame(8, $check->severity);
        $this->assertStringContainsString("'continue to payment' appears at character", $check->evidence_text);
        $this->assertStringContainsString('none of shipping cost, shipping options appears before it', $check->evidence_text);
        $this->assertSame('trigger_found', $target->fresh()->status);
        $this->assertNotNull($target->fresh()->last_checked_at);
    }

    public function test_it_does_not_fire_when_shipping_cost_is_shown_before_the_button(): void
    {
        $this->brokenCheckoutRule();
        $target = $this->target();

        Http::fake([
            'acmecheckout.example.com/*' => Http::response(
                '<h1>Checkout</h1><p>Shipping cost: $6.50</p><button>Continue to payment</button>'
            ),
        ]);

        $check = (new TriggerCheck())->run($target);

        $this->assertSame('no_trigger', $check->status);
        $this->assertStringContainsString("'continue to payment' is preceded by 'shipping cost'", $check->evidence_text);
        $this->assertSame('checked', $target->fresh()->status);
    }

    public function test_it_does_not_fire_when_the_payment_button_is_not_on_the_page(): void
    {
        $this->brokenCheckoutRule();
        $target = $this->target();

        Http::fake(['acmecheckout.example.com/*' => Http::response('<h1>Blog</h1>')]);

        $check = (new TriggerCheck())->run($target);

        $this->assertSame('no_trigger', $check->status);
        $this->assertStringContainsString('does not contain', $check->evidence_text);
    }

    public function test_it_fires_on_a_broken_link_answering_404(): void
    {
        Rule::create([
            'trigger_type' => 'broken_link',
            'rule_text' => 'The linked destination answers 404.',
            'keywords' => ['link', '404', 'broken'],
            'missing_signals' => ['working destination'],
            'fix' => 'Replace the dead link with a live page, or remove it.',
            'why_it_matters' => 'A dead link breaks the path from interest to purchase.',
            'estimated_impact' => 'recovered link traffic',
            'severity' => 5,
            'active' => true,
        ]);

        $target = $this->target('broken_link');

        Http::fake(['acmecheckout.example.com/*' => Http::response('<a>Order now</a>', 404)]);

        $check = (new TriggerCheck())->run($target);

        $this->assertSame('triggered', $check->status);
        $this->assertStringContainsString('HTTP 404', $check->evidence_text);
        $this->assertSame(5, $check->severity);
    }

    public function test_a_working_link_does_not_fire_the_broken_link_rule(): void
    {
        Rule::create([
            'trigger_type' => 'broken_link',
            'rule_text' => 'The linked destination answers 404.',
            'keywords' => ['link', '404', 'broken'],
            'missing_signals' => ['working destination'],
            'fix' => 'Replace the dead link.',
            'why_it_matters' => 'A dead link breaks the funnel.',
            'estimated_impact' => 'recovered link traffic',
            'severity' => 5,
            'active' => true,
        ]);

        $target = $this->target('broken_link');

        Http::fake(['acmecheckout.example.com/*' => Http::response('<a>Order now</a>', 200)]);

        $check = (new TriggerCheck())->run($target);

        $this->assertSame('no_trigger', $check->status);
        $this->assertStringContainsString('The link resolves', $check->evidence_text);
    }

    public function test_the_manual_mobile_cta_trigger_stores_the_evidence_maya_types(): void
    {
        Rule::create([
            'trigger_type' => 'missing_mobile_cta',
            'rule_text' => 'The mobile view has no visible call to action above the fold.',
            'keywords' => ['mobile', 'cta', 'buy', 'sign up'],
            'missing_signals' => ['visible button above the fold'],
            'fix' => 'Move the primary call to action above the fold on mobile.',
            'why_it_matters' => 'Mobile visitors leave before they ever see the action.',
            'estimated_impact' => '+3-7% mobile click-through',
            'severity' => 6,
            'active' => true,
        ]);

        $target = $this->target('missing_mobile_cta');
        $target->update(['evidence_note' => 'No add-to-cart button visible above the fold on the mobile screenshot.']);

        Http::fake(['acmecheckout.example.com/*' => Http::response('<h1>Homepage</h1>')]);

        $check = (new TriggerCheck())->run($target);

        $this->assertSame('triggered', $check->status);
        $this->assertSame('Manual evidence: No add-to-cart button visible above the fold on the mobile screenshot.', $check->evidence_text);
        $this->assertSame(6, $check->severity);
    }

    public function test_the_manual_trigger_without_evidence_text_records_no_trigger(): void
    {
        Rule::create([
            'trigger_type' => 'missing_mobile_cta',
            'rule_text' => 'The mobile view has no visible call to action above the fold.',
            'keywords' => ['mobile', 'cta'],
            'missing_signals' => ['visible button above the fold'],
            'fix' => 'Move the call to action above the fold.',
            'why_it_matters' => 'Mobile visitors leave.',
            'estimated_impact' => '+3-7% mobile click-through',
            'severity' => 6,
            'active' => true,
        ]);

        $target = $this->target('missing_mobile_cta');

        Http::fake(['acmecheckout.example.com/*' => Http::response('<h1>Homepage</h1>')]);

        $check = (new TriggerCheck())->run($target);

        $this->assertSame('no_trigger', $check->status);
        $this->assertStringContainsString('Manual trigger: add evidence text', $check->evidence_text);
    }

    public function test_a_switched_off_rule_is_reported_instead_of_firing(): void
    {
        $rule = $this->brokenCheckoutRule();
        $rule->update(['active' => false]);
        $target = $this->target();

        Http::fake(['acmecheckout.example.com/*' => Http::response('<button>Continue to payment</button>')]);

        $check = (new TriggerCheck())->run($target);

        $this->assertSame('rule_inactive', $check->status);
        $this->assertStringContainsString('No active rule for trigger type', $check->evidence_text);
        $this->assertSame('checked', $target->fresh()->status);
    }

    public function test_a_url_that_cannot_be_reached_is_recorded_as_a_fetch_failure(): void
    {
        $this->brokenCheckoutRule();
        $target = $this->target();

        Http::fake(function (Request $request) {
            throw new \RuntimeException('Connection refused for '.$request->url());
        });

        $check = (new TriggerCheck())->run($target);

        $this->assertSame('fetch_failed', $check->status);
        $this->assertStringContainsString('GET https://acmecheckout.example.com/checkout failed', $check->evidence_text);
        $this->assertSame('checked', $target->fresh()->status);
    }
}
