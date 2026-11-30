<?php

namespace Tests\Feature;

use Database\Seeders\OwnPackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The public side of OwnPack: the pitch, the catalog, and the redirect that
 * protects the app pages behind Albert Pass sign-in.
 */
class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OwnPackSeeder::class);
    }

    public function test_the_landing_page_makes_the_ownership_promise_and_shows_both_offers(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Software you actually own');
        $response->assertSee('OwnPack Starter Pack');
        $response->assertSee('$99.00');
        $response->assertSee('OwnPack Pilot');
        $response->assertSee('$49.00');
        $response->assertSee('Get the starter pack');
        $response->assertSee('Sign pilot');
        $response->assertSee('Local install. No recurring subscription.');
    }

    public function test_the_landing_page_lists_the_three_tool_slots(): void
    {
        $response = $this->get('/');

        $response->assertSee('note-taking');
        $response->assertSee('PDF editing');
        $response->assertSee('time tracking');
    }

    public function test_the_catalog_lists_every_published_product_once(): void
    {
        $response = $this->get('/catalog');

        $response->assertOk();
        $response->assertSee('OwnPack Starter Pack');
        $response->assertSee('OwnPack Pilot');
        $this->assertSame(2, count($response->original['products'] ?? []));
    }

    public function test_a_product_page_shows_tools_requirements_and_license_terms(): void
    {
        $response = $this->get('/catalog/starter-pack');

        $response->assertOk();
        $response->assertSee('What is included');
        $response->assertSee('System requirements');
        $response->assertSee('macOS 12+ or any recent Linux');
        $response->assertSee('One-time license');
        $response->assertSee('tokenized download link');
    }

    public function test_an_unpublished_product_does_not_appear_in_the_catalog(): void
    {
        $draft = \App\Models\Product::create([
            'name' => 'Draft pack',
            'slug' => 'draft-pack',
            'kind' => 'starter_pack',
            'price_cents' => 100,
            'license_type' => 'one_time',
            'is_published' => false,
        ]);

        $response = $this->get('/catalog');

        $response->assertOk();
        $response->assertDontSee('Draft pack');
        $this->assertSame(2, \App\Models\Product::published()->count());
        $this->assertFalse($draft->is_published);
    }

    public function test_guests_are_sent_to_sign_in_for_the_app_pages(): void
    {
        foreach (['/dashboard', '/billing', '/licenses', '/settings', '/pilot', '/admin/catalog'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_the_sign_in_page_offers_albert_pass_only(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Continue with WorkOS');
        $response->assertSee('no password stored here');
    }
}
