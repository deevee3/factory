<?php

namespace Tests\Feature;

use App\Models\MonthlyCheckin;
use App\Models\MonthlyReminder;
use App\Models\PlanAccess;
use App\Models\User;
use Tests\TestCase;

class MonthlyCheckInTest extends TestCase
{
    private function user(string $email): User
    {
        return User::create([
            'name' => 'Check In',
            'email' => $email,
            'workos_id' => 'workos_'.$email,
        ]);
    }

    public function test_a_free_user_cannot_submit_a_monthly_check_in(): void
    {
        $response = $this->actingAs($this->user('free@example.com'))->post('/check-ins', [
            'month' => now()->format('Y-m'),
            'progress_summary' => 'I walked twice a week and volunteered.',
            'next_action' => 'Call the community centre.',
        ]);

        $response->assertRedirect('/billing');
        $this->assertStringContainsString('Monthly check-ins are for the $29/mo plan', session('error'));
        $this->assertSame(0, MonthlyCheckin::count());
    }

    public function test_a_monthly_member_submits_the_check_in_and_the_reminder_is_closed(): void
    {
        $user = $this->user('monthly@example.com');
        PlanAccess::grant($user->id, 'monthly');

        $month = now()->format('Y-m');

        $this->actingAs($user)->get('/check-ins')->assertOk()->assertSee('Save check-in');

        $response = $this->actingAs($user)->post('/check-ins', [
            'month' => $month,
            'progress_summary' => 'Two tutoring sessions, one networking event.',
            'next_action' => 'Set prices for the micro-business offer.',
        ]);

        $response->assertRedirect('/check-ins');
        $this->assertStringContainsString('Check-in saved', session('status'));

        $checkin = MonthlyCheckin::where('user_id', $user->id)->first();
        $this->assertNotNull($checkin);
        $this->assertSame($month, $checkin->month);
        $this->assertNotNull($checkin->submitted_at);

        $this->assertSame('done', MonthlyReminder::ensure($user->id, $month)->status);

        $this->actingAs($user)->get('/check-ins')
            ->assertOk()
            ->assertSee('Two tutoring sessions, one networking event.');
    }

    public function test_a_monthly_member_inside_the_grace_period_can_still_check_in(): void
    {
        $user = $this->user('grace@example.com');
        PlanAccess::grant($user->id, 'monthly');
        PlanAccess::markPastDue($user->id, 7);

        $this->assertTrue(PlanAccess::hasMonthly($user->id));

        $response = $this->actingAs($user)->post('/check-ins', [
            'month' => now()->format('Y-m'),
            'progress_summary' => 'Kept going while the payment issue is sorted out.',
            'next_action' => 'Talk to Stripe about the failed card.',
        ]);

        $response->assertRedirect('/check-ins');
        $this->assertSame(1, MonthlyCheckin::where('user_id', $user->id)->count());
    }

    public function test_a_lapsed_monthly_member_is_sent_to_billing(): void
    {
        $user = $this->user('lapsed@example.com');
        PlanAccess::grant($user->id, 'monthly');
        PlanAccess::markPastDue($user->id, 7);
        PlanAccess::where('user_id', $user->id)->update(['expires_at' => now()->subDay()]);

        $this->assertFalse(PlanAccess::hasMonthly($user->id));

        $response = $this->actingAs($user)->post('/check-ins', [
            'month' => now()->format('Y-m'),
            'progress_summary' => 'Still trying things, but the plan expired.',
            'next_action' => 'Renew or buy the full plan.',
        ]);

        $response->assertRedirect('/billing');
        $this->assertSame(0, MonthlyCheckin::where('user_id', $user->id)->count());
    }

    public function test_check_in_month_format_is_validated(): void
    {
        $user = $this->user('monthly2@example.com');
        PlanAccess::grant($user->id, 'monthly');

        $response = $this->actingAs($user)->post('/check-ins', [
            'month' => 'December 2026',
            'progress_summary' => 'Some progress happened this month.',
            'next_action' => 'Do one more experiment.',
        ]);

        $response->assertSessionHas('errors');
        $this->assertSame(0, MonthlyCheckin::count());
    }

    public function test_a_reminder_row_is_created_for_the_current_month_for_subscribers(): void
    {
        $user = $this->user('reminder@example.com');
        PlanAccess::grant($user->id, 'monthly');

        $this->actingAs($user)->get('/check-ins')->assertOk();

        $reminder = MonthlyReminder::where('user_id', $user->id)->first();
        $this->assertNotNull($reminder);
        $this->assertSame('pending', $reminder->status);
    }
}
