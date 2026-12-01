<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_shows_the_brand_the_problem_and_the_sample_data(): void
    {
        $response = $this->get('/');

        $response->assertOK();
        $response->assertSee('Still Here');
        $response->assertSee('Movie');
        $response->assertSee('120 min');
        $response->assertSee('You stayed present.');
        $response->assertSee('$19');
    }

    public function test_guests_are_redirected_to_sign_in_for_every_app_page(): void
    {
        foreach (['/dashboard', '/history', '/pack', '/settings', '/billing'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }

        $this->post('/sessions', ['content_type_id' => 1])->assertRedirect('/login');
    }

    public function test_sign_in_page_names_albert_pass_and_links_to_workos(): void
    {
        $response = $this->get('/login');

        $response->assertOK();
        $response->assertSee('Albert Pass');
        $response->assertSee('/auth/start');
    }
}
