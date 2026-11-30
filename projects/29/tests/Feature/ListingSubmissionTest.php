<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Item;
use App\Models\SubmissionReview;
use App\Models\User;
use App\Services\LocalOnlyRule;
use Tests\TestCase;

class ListingSubmissionTest extends TestCase
{
    public function test_a_local_only_submission_is_stored_queued_for_review_and_shown(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/listings', [
            'name' => 'Norwood street fair on Main Street',
            'location' => 'Main Street, Norwood, OH 45211',
            'neighborhood' => 'norwood',
            'why_only_works_here' => 'The blocks around Main Street and the Norwood High alumni crowd.',
            'evidence' => 'The city blocks it and only Norwood residents walk it.',
        ]);

        $item = Item::orderBy('id', 'desc')->first();

        $response->assertRedirect(route('items.show', $item));
        $response->assertSessionHas('status');

        $this->assertSame(6, Item::count());
        $this->assertSame('pending', SubmissionReview::first()->reviewer_status);
        $this->assertSame(1, Business::count());
        // A submitted listing is free until a Stripe subscription pays for it.
        $this->assertSame('free', Business::first()->status);

        $directory = $this->get('/directory');
        $directory->assertOk();
        $this->assertStringContainsString('Norwood street fair on Main Street', $directory->getContent());
    }

    public function test_a_submission_that_does_not_pass_the_rule_is_not_shown(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/listings', [
            'name' => 'Franchise coffee chain with delivery anywhere',
            'location' => 'Online-only',
            'neighborhood' => 'downtown',
            'why_only_works_here' => 'It is a scalable franchise with nationwide delivery.',
            'evidence' => 'Standardized menu, ships to any city.',
        ]);

        $response->assertRedirect(route('listings.create'));
        $response->assertSessionHas('error');

        $item = Item::orderBy('id', 'desc')->first();

        // Stored for review, but the rule keeps it out of the directory: the
        // app refuses to scale beyond Cincinnati.
        $this->assertFalse((new LocalOnlyRule())->passes($item->ruleText()));

        $directory = $this->get('/directory');
        $directory->assertOk();
        $this->assertStringNotContainsString(route('items.show', $item), $directory->getContent());

        // Its detail page is not open either, so it cannot reach a visitor.
        $this->get(route('items.show', $item))->assertRedirect('/directory');
    }

    public function test_the_submission_form_lists_the_neighborhoods(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/listings/new');

        $response->assertOk();
        $response->assertSee('Over-the-Rhine');
        $response->assertSee('Covington');
    }
}
