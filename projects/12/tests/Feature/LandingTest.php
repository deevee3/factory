<?php

namespace Tests\Feature;

use App\Models\SpendRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_landing_page_shows_the_product_the_sample_decisions_and_plans(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('SpendGate');
        $response->assertSee('Spend controls for agents');
        $response->assertSee('Sample decisions from the seeded ledger');
        $response->assertSee('Sign in with Albert Pass');
        $response->assertSee('View sample rules');
        $response->assertSee('$99/mo');
        $response->assertSee('$299/mo');
        $response->assertSee('$499/mo');
    }

    public function test_the_seed_ships_the_three_prd_sample_requests_with_the_expected_decisions(): void
    {
        $this->assertSame(3, SpendRequest::count());

        $byMerchant = SpendRequest::all()->keyBy('merchant');

        $this->assertSame('approve', $byMerchant['GitHub Copilot']->decision);
        $this->assertSame(0, $byMerchant['GitHub Copilot']->score);
        $this->assertSame(50.0, $byMerchant['GitHub Copilot']->approved_amount);

        $this->assertSame('limit', $byMerchant['AWS']->decision);
        $this->assertSame(60, $byMerchant['AWS']->score);
        $this->assertSame(100.0, $byMerchant['AWS']->approved_amount);

        $this->assertSame('deny', $byMerchant['GiftCardShop']->decision);
        $this->assertSame(120, $byMerchant['GiftCardShop']->score);
        $this->assertSame(0.0, $byMerchant['GiftCardShop']->approved_amount);
    }

    public function test_the_sample_rules_page_is_public_and_shows_the_scoring_table(): void
    {
        $response = $this->get('/sample-rules');

        $response->assertOk();
        $response->assertSee('Scoring table');
        $response->assertSee('amount_over_budget');
        $response->assertSee('+100');
        $response->assertSee('gift, crypto, casino, lottery, wire, cash, prepaid, offshore, unknown, adult, gambling');
        $response->assertSee('gift cards');
    }

    public function test_guests_are_sent_to_sign_in_for_every_app_page(): void
    {
        foreach (['/dashboard', '/requests/create', '/transactions', '/flags', '/rules', '/api-keys', '/settings', '/billing', '/audit/export'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }
}
