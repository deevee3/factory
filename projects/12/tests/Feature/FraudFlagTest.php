<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\SpendRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FraudFlagTest extends TestCase
{
    use RefreshDatabase;

    private function teamWithFlag(): Team
    {
        $user = User::factory()->create(['workos_id' => 'user_flags']);
        $team = Team::forUser($user);

        (new SpendRequestService())->submit($team, [
            'amount' => 100,
            'merchant' => 'GiftCardShop',
            'merchant_category' => 'gift cards',
            'card_id' => 'AGENT-001',
        ], 'web');

        return $team;
    }

    public function test_flags_are_listed_and_filterable_by_severity(): void
    {
        $team = $this->teamWithFlag();

        $all = $this->actingAs($team->user)->get('/flags');
        $all->assertOk();
        $all->assertSee('Fraud flags');
        $all->assertSee('high');

        $high = $this->actingAs($team->user)->get('/flags?severity=high');
        $high->assertOk();
        $high->assertSee('GiftCardShop');

        $low = $this->actingAs($team->user)->get('/flags?severity=low');
        $low->assertOk();
        $low->assertSee('No flags match that filter.');
    }

    public function test_a_flag_can_be_marked_reviewed_and_given_a_note(): void
    {
        $team = $this->teamWithFlag();
        $flag = $team->flags()->first();

        $this->actingAs($team->user)->post('/flags/'.$flag->id.'/note', ['note' => 'Checked with the agent.']);
        $this->actingAs($team->user)->post('/flags/'.$flag->id.'/review');

        $flag->refresh();
        $this->assertTrue($flag->reviewed);
        $this->assertSame('Checked with the agent.', $flag->note);

        // Reviewing a flag is an audit event.
        $this->assertSame(1, $team->auditEvents()->where('action', 'like', 'fraud_flag_reviewed%')->count());
    }

    public function test_flag_review_is_scoped_to_the_own_team(): void
    {
        $team = $this->teamWithFlag();

        $other = User::factory()->create(['workos_id' => 'user_other_team']);
        Team::forUser($other);

        $flag = $team->flags()->first();

        $this->actingAs($other)->post('/flags/'.$flag->id.'/review')->assertForbidden();
    }

    public function test_flags_can_be_exported_as_csv(): void
    {
        $team = $this->teamWithFlag();

        $response = $this->actingAs($team->user)->get('/flags/export');

        $response->assertOk();
        $this->assertStringContainsString('"flag_id","created_at","request_id","merchant","reason","severity","reviewed","note"', $response->getContent());
        $this->assertStringContainsString('GiftCardShop', $response->getContent());
    }
}
