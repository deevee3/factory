<?php

namespace Tests\Feature;

use App\Models\Summary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AdminReviewTest extends TestCase
{
    use CoupleFixture;
    use RefreshDatabase;

    private function pendingMonthlySummary(): Summary
    {
        $couple = $this->couple($this->user(['email' => 'couple@example.com', 'plan' => 'pilot']));

        return Summary::create([
            'couple_id' => $couple->id,
            'type' => 'monthly',
            'week_start' => Carbon::today()->startOfWeek(),
            'week_end' => Carbon::today()->endOfWeek(),
            'summary_text' => 'Relationship score: 50. Stress rising for partner A.',
            'relationship_score' => 50,
            'stress_score' => 70,
            'mood_score' => 50,
            'conflict_score' => 10,
            'review_status' => 'pending',
        ]);
    }

    public function test_a_regular_user_cannot_open_admin_review(): void
    {
        $this->signInCouple();

        $this->get('/admin/reviews')->assertForbidden();
    }

    public function test_staff_can_read_a_summary_and_mark_it_reviewed(): void
    {
        $summary = $this->pendingMonthlySummary();

        $staff = $this->user(['email' => 'den-staff@example.com', 'role' => 'staff']);
        Auth::login($staff);

        $this->get('/admin/reviews')
            ->assertOK()
            ->assertSee('Relationship score: 50');

        $this->post('/admin/reviews/'.$summary->id, [
            'summary_text' => "Relationship score: 50. Partner A's stress has been high for three days.",
        ])->assertRedirect('/admin/reviews');

        $summary->refresh();

        $this->assertSame('reviewed', $summary->review_status);
        $this->assertSame('den-staff@example.com', $summary->reviewed_by);
        $this->assertNotNull($summary->reviewed_at);
    }

    public function test_staff_status_also_comes_from_the_email_allowlist(): void
    {
        $staff = $this->user(['email' => 'staff@example.com', 'role' => 'user']);

        $this->assertTrue($staff->isStaff());

        Auth::login($staff);

        $this->get('/admin/reviews')->assertOK();
    }
}
