<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    public function test_the_dashboard_shows_the_account_and_my_tasks(): void
    {
        $user = User::factory()->create([
            'workos_id' => 'dash_user',
            'credits' => 2,
            'plan_status' => 'monthly',
        ]);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Cancel the gym membership',
            'category' => 'gym',
            'provider' => 'FitLife Gym',
            'phone_number' => '555-0190',
            'status' => 'queued',
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Cancel the gym membership');
        $response->assertSee('queued');
        $response->assertSee('2 call credits');
        $response->assertSee('monthly');
    }

    public function test_the_dashboard_never_shows_another_users_tasks(): void
    {
        $user = User::factory()->create(['workos_id' => 'dash_user2']);
        $other = User::factory()->create(['workos_id' => 'dash_other']);

        Task::create([
            'user_id' => $other->id,
            'title' => 'Someone elses private call',
            'category' => 'other',
            'provider' => 'Confidential Co',
            'phone_number' => '555-0191',
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $this->assertStringNotContainsString('Someone elses private call', $response->getContent());
    }

    public function test_a_flagged_task_still_shows_its_status_on_the_dashboard(): void
    {
        $user = User::factory()->create(['workos_id' => 'dash_needs_user']);

        Task::create([
            'user_id' => $user->id,
            'title' => 'Dispute the medical bill',
            'category' => 'medical',
            'provider' => 'HealthFirst',
            'phone_number' => '555-0192',
            'status' => 'needs_user',
            'needs_user_action' => 'Upload the bill PDF',
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Dispute the medical bill');
        $response->assertSee('needs_user');
    }
}
