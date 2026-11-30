<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_landing_page_loads_and_shows_the_app_identity(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Afterthought');
        $response->assertSee('The assistant that notices before you ask.', false);
        $response->assertSee('Sign in');
    }

    public function test_the_landing_preview_is_built_from_the_seeded_database_rows(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        // Real seed rows, not a mock: the PRD rule table and sample meetings.
        $response->assertSee('Invoice overdue');
        $response->assertSee('Reply requested');
        $response->assertSee('Client kickoff');
        $response->assertSee('Sarah Chen');
    }

    public function test_the_landing_page_has_no_fake_interactive_controls(): void
    {
        $html = $this->get('/')->getContent();

        // The only action on the page is the sign-in link, so there is no form.
        $this->assertStringNotContainsString('<form', $html);
        $this->assertStringNotContainsString('onclick', $html);
    }

    public function test_guests_are_sent_to_sign_in_for_every_app_page(): void
    {
        foreach (['/dashboard', '/billing', '/inbox', '/calendar', '/tasks', '/suggestions', '/rules', '/imports', '/reminders', '/activity', '/reports', '/settings'] as $path) {
            $response = $this->get($path);

            $response->assertRedirect('/login');
        }
    }
}
