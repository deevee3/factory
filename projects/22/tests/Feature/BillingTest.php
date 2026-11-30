<?php

namespace Tests\Feature;

use App\Models\BillingEvent;
use App\Models\FeaturedListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_billing_reports_honestly_when_the_stripe_keys_are_placeholders(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/billing')
            ->assertStatus(200)
            ->assertSee("Billing isn't set up yet", false);
    }

    public function test_subscribe_does_not_call_stripe_with_placeholder_keys(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/billing/subscribe')
            ->assertRedirect('/billing')
            ->assertSessionHas('error', "Billing isn't set up yet: Stripe keys are placeholders. Add this app's Stripe secret and the Business Featured Listing price ID to .env.");
    }

    public function test_a_business_listing_is_saved_as_a_draft_when_stripe_is_not_configured(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/listing', [
            'business_name' => 'Over-the-Rhine Coffee House',
            'neighborhood' => 'Over-the-Rhine',
            'action_text' => 'Buy a cup of coffee and drink it standing.',
            'proof_type' => 'note',
            'nearby_place' => 'Findlay Market',
            'promo_code' => 'OTRTEST',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
        ])->assertRedirect('/listing');

        $listing = FeaturedListing::latest('id')->first();

        $this->assertSame('draft', $listing->status);
        $this->assertSame('Over-the-Rhine Coffee House', $listing->business_name);
    }

    public function test_the_listing_form_renders_with_defaults_when_no_draft_exists(): void
    {
        $user = User::factory()->create();

        FeaturedListing::where('status', 'draft')->delete();

        $this->actingAs($user)->get('/listing')
            ->assertStatus(200)
            ->assertSee('Feature your business')
            ->assertSee(now()->toDateString())
            ->assertSee(now()->addDays(7)->toDateString());
    }

    public function test_the_listing_form_requires_a_business_name_and_dates(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/listing', [
            'neighborhood' => 'Over-the-Rhine',
        ])->assertSessionHasErrors(['business_name', 'action_text', 'proof_type', 'start_date', 'end_date']);
    }
}
