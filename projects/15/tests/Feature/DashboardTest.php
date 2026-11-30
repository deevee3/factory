<?php

namespace Tests\Feature;

use App\Models\RuleRun;
use App\Models\Suggestion;
use App\Models\User;
use App\Support\DemoData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_dashboard_lists_suggestions_generated_from_stored_rows(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'dash_user']);
        DemoData::seed($user);

        $this->actingAs($user)->post('/dashboard/run-rules');

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('What I noticed today');
        $response->assertSee('Flag overdue invoice');
        $response->assertSee('scheduled re-check every 60 minutes');
        $response->assertSee('Pro plan only'); // Free account: scheduled runs are Pro
    }

    public function test_running_the_rules_from_the_dashboard_records_rule_runs(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'dash_user']);
        DemoData::seed($user);

        $response = $this->actingAs($user)->post('/dashboard/run-rules');

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('status');

        $this->assertGreaterThan(0, Suggestion::where('user_id', $user->id)->count());
        $this->assertGreaterThan(0, RuleRun::where('user_id', $user->id)->count());
    }

    public function test_the_dashboard_filter_narrows_the_suggestion_list(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'dash_user']);
        DemoData::seed($user);
        $this->actingAs($user)->post('/dashboard/run-rules');

        $ignored = Suggestion::where('user_id', $user->id)->where('signal', 'invoice_overdue')->first();
        $ignored->update(['status' => 'ignored']);

        $response = $this->actingAs($user)->get('/dashboard?status=ignored');

        $response->assertOk();
        $ignoredPage = $this->actingAs($user)->get("/dashboard?status=ignored")->getContent();
        $this->assertStringContainsString("/suggestions/".$ignored->id, $ignoredPage);

        $open = $this->actingAs($user)->get("/dashboard?status=open")->getContent();

        $this->assertStringNotContainsString("/suggestions/".$ignored->id, $open);
    }
}
