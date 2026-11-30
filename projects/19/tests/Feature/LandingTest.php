<?php

namespace Tests\Feature;

use App\Models\Deliverable;
use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_the_landing_page_explains_paid_human_review_and_shows_the_prices(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Hookline Review');
        $response->assertSee('A named person reviewed this.');
        $response->assertSee('Human review, sign-off, incident response');
        $response->assertSee('$150');
        $response->assertSee('$500');
        $response->assertSee('Start review');
        $response->assertSee('View rules');
        $response->assertSee('Pricing');
    }

    public function test_the_landing_page_shows_the_seeded_signed_off_deliverable_with_a_named_human(): void
    {
        $sample = Deliverable::where('status', 'signed_off')->latest()->first();

        $this->assertNotNull($sample, 'The migrations must seed a signed-off sample deliverable.');

        $response = $this->get('/');

        $response->assertSee($sample->title);
        $response->assertSee('Maya Chen');
        $response->assertSee('I am accountable for this sample deliverable.');
        $response->assertSee('Maya Chen will review the issue and provide a fix.');
    }

    public function test_the_rules_page_is_public_and_carries_the_seed_rules(): void
    {
        $response = $this->get('/rules');

        $response->assertOk();
        $response->assertSee('vendor contract, contract, vendor');
        $response->assertSee('Vendor contract draft');
        $response->assertSee('No human liability in this sample');
        $response->assertSee('Sample human is accountable for this sample deliverable');
        $response->assertSee('Incident form opens and saves incident to database');
        $response->assertSee('No human sign-off');
    }

    public function test_a_guest_cannot_open_the_signed_in_pages(): void
    {
        foreach (['/dashboard', '/billing', '/queue', '/settings', '/deliverables/create', '/admin/audit', '/reviewers'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_the_sign_in_page_offers_the_shared_albert_pass_flow(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Albert Pass');
        $response->assertSee('/auth/start');
    }
}
