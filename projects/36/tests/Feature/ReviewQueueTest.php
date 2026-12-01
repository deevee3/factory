<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Assessment;
use App\Models\PlanAccess;
use App\Models\Review;
use App\Models\User;
use Tests\TestCase;

class ReviewQueueTest extends TestCase
{
    private function user(string $email): User
    {
        return User::create([
            'name' => substr($email, 0, strpos($email, '@')),
            'email' => $email,
            'workos_id' => 'workos_'.$email,
        ]);
    }

    private function withAssessment(User $user): Assessment
    {
        $this->actingAs($user)->post('/assessments', [
            'label' => 'Review test',
            'age' => 66,
            'savings_band' => 'under_10k',
            'health_band' => 6,
            'skill_keyword' => 'community',
            'desired_work_keyword' => 'volunteering',
            'retirement_age' => 68,
            'available_hours' => 4,
            'income_need' => 300,
            'social_connection_need' => 'high',
            'risk_tolerance' => 'low',
        ]);

        return Assessment::where('user_id', $user->id)->first();
    }

    public function test_a_free_user_is_sent_to_billing_before_submitting_an_experiment(): void
    {
        $user = $this->user('free@example.com');
        $this->withAssessment($user);

        $response = $this->actingAs($user)->post('/reviews', [
            'experiment_text' => 'I tutored two students for $40 this week.',
        ]);

        $response->assertRedirect('/billing');
        $this->assertStringContainsString('Human review', session('error'));
        $this->assertSame(0, Review::count());
    }

    public function test_a_paid_user_submits_the_income_experiment_for_review(): void
    {
        $user = $this->user('paid@example.com');
        $assessment = $this->withAssessment($user);
        PlanAccess::grant($user->id, 'full_plan');

        $response = $this->actingAs($user)->post('/reviews', [
            'experiment_text' => 'I tutored two students for $40 this week and enjoyed it.',
        ]);

        $response->assertRedirect('/reviews');

        $review = Review::where('user_id', $user->id)->first();
        $this->assertNotNull($review);
        $this->assertSame('pending', $review->status);
        $this->assertSame($assessment->id, $review->assessment_id);

        $this->actingAs($user)->get('/reviews')->assertSee('Review #'.$review->id.' — pending');
    }

    public function test_the_experiment_text_is_validated_before_it_is_stored(): void
    {
        $user = $this->user('paid2@example.com');
        $this->withAssessment($user);
        PlanAccess::grant($user->id, 'monthly');

        $response = $this->actingAs($user)->post('/reviews', ['experiment_text' => 'short']);

        $this->assertSame(0, Review::count());
        $response->assertSessionHas('errors');
    }

    public function test_the_review_queue_is_staff_only(): void
    {
        AppSetting::where('key', 'staff_emails')->update(['value' => 'staff@example.com']);

        $staff = $this->user('staff@example.com');
        $outsider = $this->user('nobody@example.com');

        $response = $this->actingAs($outsider)->get('/admin/review-queue');

        $response->assertRedirect('/dashboard');
        $this->assertStringContainsString('review queue is staff-only', session('error'));

        $this->actingAs($staff)->get('/admin/review-queue')->assertOk()->assertSee('Allowlisted WorkOS emails');
    }

    public function test_staff_notes_a_review_and_marks_it_reviewed(): void
    {
        AppSetting::where('key', 'staff_emails')->update(['value' => 'staff@example.com']);

        $user = $this->user('paid3@example.com');
        $this->withAssessment($user);
        PlanAccess::grant($user->id, 'full_plan');

        $this->actingAs($user)->post('/reviews', [
            'experiment_text' => 'Sold three handmade clocks for $25 each at the market.',
        ]);

        $review = Review::first();
        $staff = $this->user('staff@example.com');

        $this->actingAs($staff)->post('/admin/reviews/'.$review->id.'/note', ['note' => 'Great first step.'])
            ->assertRedirect('/admin/review-queue');

        $this->actingAs($staff)->post('/admin/reviews/'.$review->id.'/complete', ['note' => 'Try scaling to six clocks.'])
            ->assertRedirect('/admin/review-queue');

        $review = $review->fresh();
        $this->assertSame('reviewed', $review->status);
        $this->assertNotNull($review->reviewed_at);
        $this->assertSame('Great first step. | Try scaling to six clocks.', $review->admin_notes);
        $this->assertSame(2, $review->notes()->count());

        $this->actingAs($user)->get('/reviews')->assertSee('Reviewed on');
    }

    public function test_staff_allowlist_is_read_from_stored_app_settings(): void
    {
        AppSetting::where('key', 'staff_emails')->update(['value' => 'staff@example.com,other@example.com']);

        $this->assertSame(['staff@example.com', 'other@example.com'], AppSetting::staffEmails());

        $this->actingAs($this->user('other@example.com'))->get('/admin/review-queue')->assertOk();
        $this->actingAs($this->user('notstaff@example.com'))->get('/admin/review-queue')->assertRedirect('/dashboard');
    }
}
