<?php

namespace Tests\Feature;

use App\Models\Artifact;
use App\Models\Audit;
use App\Models\AuditTask;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function user(string $email = 'ana@example.com'): User
    {
        return User::create([
            'workos_id' => 'user_workos_1',
            'email' => $email,
            'display_name' => 'Ana',
        ]);
    }

    public function test_sign_in_uses_the_shared_workos_application_and_reports_missing_configuration(): void
    {
        // config/workos.php ships placeholders; the app must not invent its own
        // WorkOS client id, it registers its redirect URL under Albert Pass.
        $response = $this->get('/auth/start');

        $response->assertRedirect('/login');
        $this->assertStringContainsString('Albert Pass', $response->getSession()->get('error'));
    }

    public function test_the_sign_in_page_is_available_to_visitors(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_signing_out_ends_the_session(): void
    {
        $this->actingAs($this->user())->post('/logout')->assertRedirect('/');

        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_signing_in_creates_the_app_profile_with_the_role_from_the_staff_list(): void
    {
        $staff = User::create([
            'workos_id' => 'user_staff_1',
            'email' => 'dvaughn@example.com',
            'display_name' => 'Dvaughn',
        ]);

        Profile::syncForUser($staff);

        $this->assertSame('staff', $staff->fresh()->role());
        $this->assertTrue($staff->isStaff());
    }

    public function test_only_staff_can_open_and_work_the_review_queue(): void
    {
        $user = $this->user();
        $staff = User::create([
            'workos_id' => 'user_staff_1',
            'email' => 'dvaughn@example.com',
            'display_name' => 'Dvaughn',
        ]);
        Profile::syncForUser($staff);

        $this->actingAs($user)
            ->get('/review-queue')
            ->assertRedirect('/dashboard');

        $this->actingAs($staff)->get('/review-queue')->assertOk();

        $artifact = Artifact::create(['user_id' => $user->id, 'title' => 'Outcome brief', 'status' => 'submitted']);

        $review = \App\Models\Review::create([
            'user_id' => $user->id,
            'artifact_id' => $artifact->id,
            'status' => 'pending',
        ]);

        $this->actingAs($user)->post('/review-queue/'.$review->id.'/accept')->assertRedirect('/dashboard');
        $this->assertSame('pending', $review->fresh()->status);

        $this->actingAs($staff)->post('/review-queue/'.$review->id.'/accept')->assertRedirect('/review-queue');
        $this->assertSame('accepted', $review->fresh()->status);

        $this->actingAs($staff)->post('/review-queue/'.$review->id.'/note', ['note' => 'Add the deadline and owner.'])
            ->assertRedirect('/review-queue');

        $this->assertCount(1, $review->fresh()->staffNotes);
    }

    public function test_saving_a_profile_updates_the_app_profile_fields(): void
    {
        $user = $this->user();
        Profile::syncForUser($user);

        $this->actingAs($user)->put('/settings', ['name' => 'Ana Rivera'])->assertRedirect('/settings');

        $this->assertSame('Ana Rivera', $user->fresh()->display_name);
        $this->assertSame('Ana Rivera', Profile::first()->name);
    }

    public function test_deleting_an_audit_removes_the_audit_and_its_tasks(): void
    {
        $user = $this->user();

        $audit = Audit::create(['user_id' => $user->id, 'week_start' => '2026-11-21', 'status' => 'draft']);
        AuditTask::createForAudit($audit, 1, 'Attend alignment meeting', 'theater');

        $this->actingAs($user)->delete('/audits/'.$audit->id)->assertRedirect('/audits');

        $this->assertSame(0, Audit::count());
        $this->assertSame(0, AuditTask::count());
    }
}
