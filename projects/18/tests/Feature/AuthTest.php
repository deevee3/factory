<?php

namespace Tests\Feature;

use App\Models\Room;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_guests_are_sent_to_sign_in_from_the_dashboard_and_billing(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/billing')->assertRedirect('/login');
        $this->get('/settings')->assertRedirect('/login');
        $this->get('/join')->assertRedirect('/login');
    }

    public function test_a_guest_cannot_open_a_room_feed(): void
    {
        $room = Room::first();

        $this->get(route('rooms.feed', $room))->assertRedirect('/login');
    }

    public function test_the_landing_page_is_open_to_visitors(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_sign_in_starts_the_albert_pass_authorize_url(): void
    {
        $response = $this->get('/auth/start');

        $location = $response->headers->get('Location');

        $this->assertStringContainsString('api.workos.com/user_management/authorize', $location);
        // The shared Albert Pass client id and the app's own redirect URL.
        $this->assertStringContainsString('client_id=client_01JTESTSHAREDALBERTPASS', $location);
        $this->assertStringContainsString('redirect_uri=http%3A%2F%2Flocalhost%3A8000%2Fauthenticate', $location);
        $this->assertStringContainsString('provider=authkit', $location);
    }

    public function test_sign_in_names_the_missing_configuration_when_it_is_a_placeholder(): void
    {
        config(['workos.client_id' => 'replace_with_the_shared_albert_pass_client_id']);
        config(['workos.api_key' => 'replace_with_the_shared_albert_pass_api_key']);

        $response = $this->get('/auth/start');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error', 'Sign-in is not configured for this app yet. Copy .env.example to .env and set WORKOS_CLIENT_ID (client_...) and WORKOS_API_KEY from the shared Albert Pass WorkOS application, then sign in again.');
    }

    public function test_the_callback_without_a_code_returns_to_sign_in(): void
    {
        $response = $this->get('/authenticate');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error', 'Sign-in was not completed. Please try again.');
    }
}
