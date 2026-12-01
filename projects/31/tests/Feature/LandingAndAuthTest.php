<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdLoopSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingAndAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new AdLoopSeeder())->run();
    }

    public function test_landing_page_shows_the_offer_pricing_and_seeded_sample_brief(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('AdLoop');
        $response->assertSee('Sample brief pack (default winner W1)');
        $response->assertSee('I tried this for 30 days');
        $response->assertSee('$500');
        $response->assertSee('$1,500');
        $response->assertSee('$2,520');
    }

    public function test_guests_are_sent_to_sign_in_for_dashboard_and_billing(): void
    {
        foreach (['/dashboard', '/billing', '/packs', '/weekly', '/rules', '/settings', '/briefs/new', '/case-studies'] as $path) {
            $response = $this->get($path);

            $response->assertRedirect('/login');
        }
    }

    public function test_sign_in_starts_the_shared_albert_pass_workos_flow(): void
    {
        config(['workos.client_id' => 'client_test_albert_pass']);
        config(['workos.redirect_url' => 'http://localhost:8000/authenticate']);

        $response = $this->get('/auth/start');

        $url = $response->headers->get('Location');

        $this->assertStringContainsString('api.workos.com/user_management/authorize', $url);
        $this->assertStringContainsString('client_id=client_test_albert_pass', $url);
        $this->assertStringContainsString('provider=authkit', $url);
        $this->assertStringContainsString(rawurlencode('http://localhost:8000/authenticate'), $url);
    }

    public function test_sign_in_reports_missing_albert_pass_credentials_instead_of_a_workos_error(): void
    {
        config(['workos.client_id' => 'client_your_albert_pass_client_id']);

        $response = $this->get('/auth/start');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error', 'Albert Pass sign-in is not configured yet. Set WORKOS_CLIENT_ID and WORKOS_API_KEY in .env, then sign in again.');

        $page = $this->get('/login');
        $page->assertOk();
        $page->assertSee('Albert Pass sign-in is not configured yet.');
        $page->assertSee('Set WORKOS_CLIENT_ID and WORKOS_API_KEY in .env');
    }

    public function test_callback_without_a_code_returns_to_sign_in(): void
    {
        $response = $this->get('/authenticate');

        $response->assertRedirect('/login');
    }

    public function test_dashboard_shows_plan_weekly_target_and_quick_actions(): void
    {
        $user = User::create([
            'name' => 'Ada Operator',
            'email' => 'ada@example.com',
            'workos_id' => 'workos_user_1',
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Ada Operator');
        $response->assertSee('Free plan');
        $response->assertSee('weekly target 5');
        $response->assertSee('plan max 5 variations');
    }

    public function test_starting_the_pilot_records_the_pilot_and_a_starter_pack(): void
    {
        $user = User::create([
            'name' => 'Reynard',
            'email' => 'reynard@example.com',
            'workos_id' => 'workos_user_2',
        ]);

        $response = $this->actingAs($user)->get('/pilot/start');

        $response->assertRedirect();

        $this->assertNotNull(\App\Models\PilotSignup::where('user_id', $user->id)->first());
        $this->assertSame('pilot', $user->fresh()->pilot_status);
        $pack = \App\Models\BriefPack::where('user_id', $user->id)->first();
        $this->assertNotNull($pack);
        $this->assertSame(5, $pack->target_count);
        $this->assertSame(5, \App\Models\Brief::where('pack_id', $pack->id)->count());
    }
}
