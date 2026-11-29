<?php

namespace Tests\Feature;

use App\Models\FraudFlag;
use App\Models\Receipt;
use App\Models\SpendRequest;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpendRequestTest extends TestCase
{
    use RefreshDatabase;

    private function team(): Team
    {
        $user = User::factory()->create(['workos_id' => 'user_requests']);
        $team = Team::forUser($user);

        return $team;
    }

    public function test_an_allowed_request_is_approved_and_draws_down_the_card_budget(): void
    {
        $team = $this->team();

        $response = $this->actingAs($team->user)->post('/requests', [
            'amount' => 50,
            'merchant' => 'GitHub Copilot',
            'merchant_category' => 'software',
            'purpose' => 'agent tooling',
            'card_id' => 'AGENT-001',
            'context' => 'Within budget.',
        ]);

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('status');

        $request = SpendRequest::latest('id')->first();
        $this->assertSame('approve', $request->decision);
        $this->assertSame(0, $request->score);
        $this->assertSame(50.0, $request->approved_amount);

        $card = $team->cards()->first();
        $this->assertSame(450.0, $card->remaining_budget);

        $receipt = Receipt::latest('id')->first();
        $this->assertSame($request->id, $receipt->request_id);
        $this->assertMatchesRegularExpression('/^R-\d{4}-\d{4}$/', $receipt->receipt_number);
        $this->assertSame(50.0, $receipt->amount);
        $this->assertSame('GitHub Copilot', $receipt->merchant);

        // The decision is written to the audit trail too.
        $this->assertSame(1, $team->auditEvents()->where('action', 'like', 'request.approved%')->count());
    }

    public function test_an_over_daily_limit_request_is_limited_to_the_card_max_amount(): void
    {
        $team = $this->team();

        $this->actingAs($team->user)->post('/requests', [
            'amount' => 250,
            'merchant' => 'AWS',
            'merchant_category' => 'cloud',
            'purpose' => 'agent compute',
            'card_id' => 'AGENT-001',
        ]);

        $request = SpendRequest::latest('id')->first();
        $this->assertSame('limit', $request->decision);
        $this->assertSame(100.0, $request->approved_amount);
        $this->assertSame(400.0, $team->cards()->first()->remaining_budget);
    }

    public function test_a_fraud_keyword_and_denied_category_request_is_denied_flagged_and_leaves_the_budget_untouched(): void
    {
        $team = $this->team();

        $this->actingAs($team->user)->post('/requests', [
            'amount' => 100,
            'merchant' => 'GiftCardShop',
            'merchant_category' => 'gift cards',
            'purpose' => 'misc',
            'card_id' => 'AGENT-001',
        ]);

        $request = SpendRequest::latest('id')->first();
        $this->assertSame('deny', $request->decision);
        $this->assertSame(120, $request->score);
        $this->assertSame(0.0, $request->approved_amount);
        $this->assertSame(500.0, $team->cards()->first()->remaining_budget);

        $flag = FraudFlag::latest('id')->first();
        $this->assertSame($request->id, $flag->request_id);
        $this->assertSame('high', $flag->severity);
        $this->assertFalse($flag->reviewed);
        $this->assertStringContainsString('fraud_keyword (+40)', $flag->reason);

        // No receipt is issued for a denied request.
        $this->assertSame(0, Receipt::whereIn('request_id', $team->requests()->pluck('id')->all())->count());
    }

    public function test_an_amount_over_the_remaining_budget_is_denied(): void
    {
        $team = $this->team();

        $this->actingAs($team->user)->post('/requests', [
            'amount' => 600,
            'merchant' => 'AWS',
            'merchant_category' => 'cloud',
            'card_id' => 'AGENT-001',
        ]);

        $request = SpendRequest::latest('id')->first();
        $this->assertSame('deny', $request->decision);
        $this->assertSame(500.0, $team->cards()->first()->remaining_budget);
    }

    public function test_a_request_for_a_card_the_team_does_not_have_is_rejected_with_a_clear_message(): void
    {
        $team = $this->team();

        $response = $this->actingAs($team->user)->post('/requests', [
            'amount' => 10,
            'merchant' => 'GitHub Copilot',
            'merchant_category' => 'software',
            'card_id' => 'AGENT-999',
        ]);

        $response->assertRedirect('/requests/create');
        $response->assertSessionHas('error');
        $this->assertStringContainsString('No active card AGENT-999 for this team', session('error'));
        $this->assertSame(0, SpendRequest::where('team_id', $team->id)->count());
    }

    public function test_invalid_input_is_rejected_before_the_engine_runs(): void
    {
        $team = $this->team();

        $response = $this->actingAs($team->user)->post('/requests', [
            'amount' => 0,
            'merchant' => '',
        ]);

        $response->assertSessionHasErrors(['amount', 'merchant']);
        $this->assertSame(0, SpendRequest::where('team_id', $team->id)->count());
    }

    public function test_the_free_plan_stops_at_10_requests_per_month_with_a_clear_message(): void
    {
        $team = $this->team();

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($team->user)->post('/requests', [
                'amount' => 1,
                'merchant' => 'GitHub Copilot',
                'merchant_category' => 'software',
                'card_id' => 'AGENT-001',
            ]);
        }

        $response = $this->actingAs($team->user)->post('/requests', [
            'amount' => 1,
            'merchant' => 'GitHub Copilot',
            'merchant_category' => 'software',
            'card_id' => 'AGENT-001',
        ]);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
        $this->assertStringContainsString('The Free plan allows 10 spend requests per month', session('error'));
        $this->assertSame(10, SpendRequest::where('team_id', $team->id)->count());
    }
}
