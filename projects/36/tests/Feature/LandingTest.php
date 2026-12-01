<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Path;
use App\Models\Rule;
use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_the_landing_page_explains_the_problem_and_shows_the_sample_plan(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Second Act Engine');
        $response->assertSee('How it works');
        $response->assertSee('Sample plan (no sign-in needed)');
        $response->assertSee('Marta');
        $response->assertSee('Part-time work');
        // Plans come from config/second_act.php, and both prices are shown.
        $response->assertSee('$99');
        $response->assertSee('$29');
    }

    public function test_the_sample_plans_on_the_landing_page_come_from_the_seeded_database(): void
    {
        $response = $this->get('/');

        $response->assertOk();

        // Seeded vocabulary: 3 paths and the 6 PRD rules.
        $this->assertSame(3, Path::count());
        $this->assertSame(6, Rule::count());
        $this->assertSame(3, Assessment::where('is_sample', true)->count());

        $marta = Assessment::where('label', 'Marta')->first();
        $this->assertSame('Part-time work', $marta->path->name);
        // 12 hrs × $75/hr = $900/mo, computed from the stored formula.
        $this->assertSame(900, $marta->income_estimate);
    }

    public function test_guests_are_sent_to_sign_in_for_every_signed_in_page(): void
    {
        foreach (['/dashboard', '/billing', '/plan', '/checklist', '/reviews', '/check-ins', '/settings', '/assessments/new'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_the_sign_in_page_shows_the_shared_albert_pass_flow_and_a_demo_sample(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Albert Pass');
        $response->assertSee('/auth/callback/second-act');
        $response->assertSee('Not signed in yet? Here is the demo sample');
        $response->assertSee('Community role');
    }
}
