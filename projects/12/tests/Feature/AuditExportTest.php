<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\SpendRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditExportTest extends TestCase
{
    use RefreshDatabase;

    private function team(string $plan): Team
    {
        $user = User::factory()->create(['workos_id' => 'user_audit_'.$plan]);
        $team = Team::forUser($user);
        $team->update(['plan' => $plan, 'billing_status' => $plan === 'free' ? 'none' : 'active']);

        (new SpendRequestService())->submit($team, [
            'amount' => 50,
            'merchant' => 'GitHub Copilot',
            'merchant_category' => 'software',
            'card_id' => 'AGENT-001',
        ], 'web');

        return $team;
    }

    public function test_audit_export_is_a_paid_feature_and_says_so(): void
    {
        $team = $this->team('free');

        $response = $this->actingAs($team->user)->get('/audit/export');

        $response->assertForbidden();
    }

    public function test_a_paid_team_gets_a_csv_of_requests_receipts_flags_and_audit_events(): void
    {
        $team = $this->team('starter');

        $response = $this->actingAs($team->user)->get('/audit/export');

        $response->assertOk();
        $this->assertStringStartsWith('text/csv', $response->headers->get('Content-Type'));

        $csv = $response->getContent();
        $this->assertStringContainsString('requests', $csv);
        $this->assertStringContainsString('"id","created_at","card_id","merchant","merchant_category","amount","decision","score","approved_amount","status"', $csv);
        $this->assertStringContainsString('GitHub Copilot', $csv);
        $this->assertStringContainsString('receipts', $csv);
        $this->assertStringContainsString('fraud_flags', $csv);
        $this->assertStringContainsString('audit_events', $csv);
        $this->assertStringContainsString('request.approved', $csv);

        // The export itself is audited.
        $this->assertSame(1, $team->auditEvents()->where('action', 'audit_export: full audit trail downloaded')->count());
    }
}
