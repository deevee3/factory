<?php

namespace Tests\Feature;

use App\Models\Item;
use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_the_landing_page_shows_the_brand_the_thesis_the_prompt_and_the_plans(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Stumble Deck');
        $response->assertSee('Cards you were not looking for.');
        $response->assertSee('more of what you clicked yesterday');
        $response->assertSee('Surprise me');
        $response->assertSeeHtml('name="prompt"');
        $response->assertSee('Sign in');
        // Pricing and the deck size come from the seeded deck, not a hard-coded number.
        $response->assertSee('$5/mo');
        $response->assertSee((string) count(Item::baseDeck()));
    }

    public function test_surprise_me_sends_a_guest_to_sign_in_with_the_prompt_preserved(): void
    {
        $response = $this->get('/draw?prompt=stuck+on+a+new+offer');

        $response->assertRedirect();
        $location = $response->headers->get('Location');

        $this->assertStringContainsString('/auth/start', $location);
        $this->assertStringContainsString('prompt=stuck', $location);
    }

    public function test_the_sign_in_page_uses_the_shared_albert_pass_application(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Albert Pass');
        $response->assertSee('/auth/start');
    }

    public function test_sign_in_without_a_workos_code_returns_to_the_login_page(): void
    {
        $response = $this->get('/authenticate');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
    }
}
