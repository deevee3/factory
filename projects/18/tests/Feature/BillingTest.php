<?php

namespace Tests\Feature;

use App\Models\BillingRecord;
use App\Models\Invite;
use App\Models\Post;
use App\Models\Room;
use App\Models\User;
use App\Services\StripeBilling;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\Support\FakeStripeBilling;
use Tests\TestCase;

class BillingTest extends TestCase
{
    private function stripeIsSetUp(): void
    {
        // The real StripeBilling decides "configured" from these values; only
        // the Cashier network call is replaced by the fake.
        $this->app->bind(StripeBilling::class, FakeStripeBilling::class);
        config(['services.stripe.key' => 'pk_test_quiet_den']);
        config(['services.stripe.secret' => 'sk_test_quiet_den']);
        config(['services.stripe.price_host_room' => 'price_test_host_room']);
    }

    public function test_the_billing_page_shows_both_plans_and_says_stripe_is_not_set_up_yet(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/billing');

        $response->assertOk();
        $response->assertSee('Free member');
        $response->assertSee('Host room');
        $response->assertSee('$9/mo');
        // Placeholders only: checkout stays off until the app has its own keys.
        $response->assertSee('Billing is not set up yet');
        $response->assertSee('Price ID');
    }

    public function test_subscribe_is_refused_while_the_stripe_keys_are_placeholders(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'host_room']);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error', "Stripe isn't set up for this app yet. Copy .env.example to .env and set STRIPE_KEY, STRIPE_SECRET, and STRIPE_PRICE_HOST_ROOM, then subscribe.");
        $this->assertSame(0, BillingRecord::count());
        $this->assertSame(0, Room::where('host_user_id', $user->id)->count());
    }

    public function test_an_unknown_plan_is_rejected(): void
    {
        $this->stripeIsSetUp();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'spaceship']);

        $response->assertSessionHasErrors('plan');
        $this->assertSame(0, BillingRecord::count());
    }

    public function test_subscribing_creates_the_room_and_a_pending_billing_record(): void
    {
        $this->stripeIsSetUp();
        $user = User::factory()->create(['name' => 'Den Host', 'stripe_id' => 'cus_den_1']);

        $response = $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'host_room']);

        $response->assertRedirect('/checkout/success?plan=host_room');

        $room = Room::where('host_user_id', $user->id)->first();
        $this->assertNotNull($room);
        $this->assertSame("Den Host's Room", $room->title);
        // Inactive until Stripe confirms the payment.
        $this->assertSame('inactive', $room->status);

        $record = BillingRecord::first();
        $this->assertSame('pending', $record->status);
        $this->assertSame('host_room', $record->plan);
        $this->assertSame($room->id, $record->room_id);

        // Subscribing also seeds the room's rules and invite code.
        $this->assertSame('50', $room->rule('max_members'));
        $this->assertSame($room->invite_code, Invite::where('room_id', $room->id)->first()->code);
    }

    public function test_a_confirmed_subscription_activates_the_room_and_the_host_can_create_another(): void
    {
        $this->stripeIsSetUp();
        $user = User::factory()->create(['stripe_id' => 'cus_den_2']);
        $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'host_room']);
        $room = Room::where('host_user_id', $user->id)->first();

        event(new WebhookReceived([
            'type' => 'customer.subscription.created',
            'data' => ['object' => [
                'id' => 'sub_den_123',
                'customer' => 'cus_den_2',
                'status' => 'active',
                'current_period_end' => now()->addMonth()->getTimestamp(),
            ]],
        ]));

        $record = BillingRecord::first();
        $this->assertSame('active', $record->status);
        $this->assertSame('sub_den_123', $record->stripe_subscription_id);
        $this->assertSame('active', Room::find($room->id)->status);

        $this->actingAs($user)->post('/rooms/create', ['title' => 'Second room'])->assertRedirect();
        $this->assertSame(2, Room::where('host_user_id', $user->id)->count());
    }

    public function test_a_failed_payment_makes_the_room_read_only(): void
    {
        $this->stripeIsSetUp();
        $user = User::factory()->create(['stripe_id' => 'cus_den_3']);
        $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'host_room']);
        $room = Room::where('host_user_id', $user->id)->first();

        // Stripe confirms the payment: the room is active and open.
        event(new WebhookReceived([
            'type' => 'customer.subscription.created',
            'data' => ['object' => [
                'id' => 'sub_den_321',
                'customer' => 'cus_den_3',
                'status' => 'active',
                'current_period_end' => now()->addMonth()->getTimestamp(),
            ]],
        ]));

        $member = User::factory()->create();
        $this->actingAs($member)->post('/join', ['code' => $room->invite_code])->assertRedirect();

        // Then the next payment fails: read-only, not deleted.
        event(new WebhookReceived([
            'type' => 'invoice.payment_failed',
            'data' => ['object' => [
                'id' => 'in_den_1',
                'customer' => 'cus_den_3',
                'parent' => 'sub_den_321',
                'status' => 'open',
            ]],
        ]));

        $this->assertSame('past_due', BillingRecord::first()->status);
        $this->assertSame('past_due', Room::find($room->id)->status);

        $postResponse = $this->actingAs($member)->post(route('rooms.posts.store', $room), [
            'title' => 'Should not be posted',
            'body' => 'Read-only room',
        ]);
        $postResponse->assertSessionHas('error', 'This room is read-only: its subscription is past_due.');
        $this->assertSame(5, Post::count());

        // Reading the room still works.
        $this->actingAs($member)->get(route('rooms.feed', $room))->assertOk();
    }

    public function test_cancelling_makes_the_room_inactive_and_disables_the_invite_codes(): void
    {
        $this->stripeIsSetUp();
        $user = User::factory()->create(['stripe_id' => 'cus_den_4']);
        $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'host_room']);
        $room = Room::where('host_user_id', $user->id)->first();

        event(new WebhookReceived([
            'type' => 'customer.subscription.deleted',
            'data' => ['object' => [
                'id' => 'sub_den_432',
                'customer' => 'cus_den_4',
                'status' => 'canceled',
            ]],
        ]));

        $this->assertSame('cancelled', BillingRecord::first()->status);
        $this->assertSame('inactive', Room::find($room->id)->status);

        $invite = Invite::where('room_id', $room->id)->first();
        $this->assertNotNull($invite->expires_at);
        $this->assertTrue($invite->expires_at->isPast());

        // An expired invite code opens nothing, and the room is no longer writable.
        $this->actingAs(User::factory()->create())
            ->post('/join', ['code' => $room->invite_code])
            ->assertSessionHas('error', 'Invite code not found');
    }

    public function test_checkout_landing_pages_report_the_result(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/checkout/success?plan=host_room')
            ->assertRedirect('/billing')
            ->assertSessionHas('status', 'Payment complete. Stripe will confirm the subscription.');

        $this->actingAs($user)->get('/checkout/cancel')
            ->assertRedirect('/billing')
            ->assertSessionHas('status', 'Checkout cancelled. No charge was made.');
    }

    public function test_retrying_payment_without_a_subscription_reports_it(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/billing/portal');

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error', 'There is no Stripe subscription to retry. Subscribe to the Host room plan first.');
    }
}
