<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Team;
use App\Models\User;
use App\Services\SpendRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    private function teamWithRequests(): Team
    {
        $user = User::factory()->create(['workos_id' => 'user_transactions']);
        $team = Team::forUser($user);

        $service = new SpendRequestService();
        $service->submit($team, ['amount' => 50, 'merchant' => 'GitHub Copilot', 'merchant_category' => 'software', 'card_id' => 'AGENT-001'], 'web');
        $service->submit($team, ['amount' => 250, 'merchant' => 'AWS', 'merchant_category' => 'cloud', 'card_id' => 'AGENT-001'], 'web');
        $service->submit($team, ['amount' => 100, 'merchant' => 'GiftCardShop', 'merchant_category' => 'gift cards', 'card_id' => 'AGENT-001'], 'web');

        return $team;
    }

    public function test_transactions_can_be_filtered_by_status_merchant_category_and_date(): void
    {
        $team = $this->teamWithRequests();

        $denied = $this->actingAs($team->user)->get('/transactions?status=denied');
        $denied->assertOk();
        $denied->assertSee('GiftCardShop');
        $denied->assertDontSee('GitHub Copilot');

        $byMerchant = $this->actingAs($team->user)->get('/transactions?merchant=aws');
        $byMerchant->assertOk();
        $byMerchant->assertSee('AWS');
        $byMerchant->assertDontSee('GiftCardShop');

        $byCategory = $this->actingAs($team->user)->get('/transactions?category=cloud');
        $byCategory->assertOk();
        $byCategory->assertSee('AWS');
        $byCategory->assertDontSee('GitHub Copilot');

        $noMatches = $this->actingAs($team->user)->get('/transactions?date=2001-01-01');
        $noMatches->assertOk();
        $noMatches->assertSee('No transactions match that filter.');

        $today = $team->requests()->latest('id')->first()->created_at->toDateString();
        $sameDay = $this->actingAs($team->user)->get('/transactions?date='.$today);
        $sameDay->assertOk();
        $sameDay->assertSee('GitHub Copilot');
    }

    public function test_a_receipt_page_shows_the_decision_and_the_fraud_flag(): void
    {
        $team = $this->teamWithRequests();
        $request = $team->requests()->where('merchant', 'GiftCardShop')->first();

        $response = $this->actingAs($team->user)->get('/transactions/'.$request->id);

        $response->assertOk();
        $response->assertSee('Receipt (none issued)');
        $response->assertSee('Fraud flags on this request');
        $response->assertSee('high');
        $response->assertSee('$100.00');
    }

    public function test_the_transactions_csv_export_contains_the_filtered_rows(): void
    {
        $team = $this->teamWithRequests();

        $response = $this->actingAs($team->user)->get('/transactions/export?status=approved');

        $response->assertOk();
        $csv = $response->getContent();
        $this->assertStringContainsString('"request_id","issued_at","card_id","merchant","merchant_category","amount","decision","score","approved_amount","status","receipt_number"', $csv);
        $this->assertStringContainsString('GitHub Copilot', $csv);
        $this->assertStringNotContainsString('AWS', $csv);
        $this->assertSame(1, substr_count(trim($csv), "\n")); // header + 1 row
    }
}
