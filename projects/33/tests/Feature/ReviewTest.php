<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Review;
use App\Models\ReviewSlot;
use App\Models\User;
use App\Services\StripeBilling;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\Support\FakeStripeBilling;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    protected function withFakeStripe(): void
    {
        $this->app->bind(StripeBilling::class, FakeStripeBilling::class);
    }

    public function test_the_review_page_lists_the_seeded_open_slots(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_review_1']);

        $response = $this->actingAs($user)->get('/review');

        $response->assertOk();
        $response->assertSee('Open slots');
        $response->assertSee('2026-12-02');
        $response->assertSee('$126');
        $this->assertSame(3, ReviewSlot::open()->count());
    }

    public function test_booking_a_slot_reserves_it_and_records_a_pending_order(): void
    {
        $this->withFakeStripe();
        $user = User::factory()->create(['workos_id' => 'user_review_2']);
        $slot = ReviewSlot::open()->first();

        $response = $this->actingAs($user)->post('/review/book', ['slot_id' => $slot->id]);

        $response->assertRedirect();

        $order = Order::where('user_id', $user->id)->first();

        $this->assertNotNull($order);
        $this->assertSame('rate_review', $order->product);
        $this->assertSame('pending', $order->status);
        $this->assertSame(126.0, $order->amount);
        $this->assertSame($slot->id, (int) $order->slot_id);

        // Reserved: the slot is no longer offered to anyone else.
        $this->assertSame('booked', $slot->fresh()->status);
        $this->assertSame(2, ReviewSlot::open()->count());
    }

    public function test_a_closed_slot_cannot_be_booked(): void
    {
        $this->withFakeStripe();
        $user = User::factory()->create(['workos_id' => 'user_review_3']);

        $slot = ReviewSlot::create([
            'date' => '2026-12-09',
            'time' => '16:00',
            'status' => 'closed',
        ]);

        $response = $this->actingAs($user)->post('/review/book', ['slot_id' => $slot->id]);

        $response->assertRedirect('/review');
        $response->assertSessionHas('error');
        $this->assertSame(0, Order::count());
    }

    public function test_a_paid_review_creates_the_booking_the_queue_works_on(): void
    {
        $this->withFakeStripe();
        $user = User::factory()->create(['workos_id' => 'user_review_4']);
        $slot = ReviewSlot::open()->first();

        $this->actingAs($user)->post('/review/book', ['slot_id' => $slot->id]);
        $order = Order::where('user_id', $user->id)->first();

        event(new WebhookReceived([
            'type' => 'checkout.session.completed',
            'data' => ['object' => ['id' => 'chk_mock_review', 'metadata' => ['order_id' => (string) $order->id]]],
        ]));

        $review = Review::where('order_id', $order->id)->first();

        $this->assertNotNull($review);
        $this->assertSame('pending', $review->status);
        $this->assertSame($slot->id, (int) $review->slot_id);

        $dashboard = $this->actingAs($user)->get('/dashboard');
        $dashboard->assertOk();
        $dashboard->assertSee('pending');

        $this->assertSame('Rate Review', $user->fresh()->planName());
    }

    public function test_only_the_admin_can_work_the_review_queue(): void
    {
        $admin = User::factory()->create(['workos_id' => 'user_admin', 'email' => 'admin@toolrank.app']);
        $other = User::factory()->create(['workos_id' => 'user_other']);

        $response = $this->actingAs($admin)->get('/review/queue');
        $response->assertOk();
        $response->assertSee('Review queue');

        $this->actingAs($other)->get('/review/queue')->assertForbidden();
    }

    public function test_the_admin_updates_a_booking_status_and_notes(): void
    {
        $this->withFakeStripe();
        $admin = User::factory()->create(['workos_id' => 'user_admin_2', 'email' => 'admin@toolrank.app']);
        $client = User::factory()->create(['workos_id' => 'user_review_5']);
        $slot = ReviewSlot::open()->first();

        $this->actingAs($client)->post('/review/book', ['slot_id' => $slot->id]);
        $order = Order::where('user_id', $client->id)->first();

        event(new WebhookReceived([
            'type' => 'checkout.session.completed',
            'data' => ['object' => ['id' => 'chk_mock_q', 'metadata' => ['order_id' => (string) $order->id]]],
        ]));

        $review = Review::where('order_id', $order->id)->first();

        $response = $this->actingAs($admin)->post('/review/queue/'.$review->id.'/status', [
            'status' => 'scheduled',
            'notes' => 'Bring the filled-in rate worksheet.',
        ]);

        $response->assertRedirect('/review/queue');

        $fresh = $review->fresh();
        $this->assertSame('scheduled', $fresh->status);
        $this->assertSame('Bring the filled-in rate worksheet.', $fresh->notes);
        $this->assertNotNull($fresh->scheduled_at);

        $page = $this->actingAs($admin)->get('/review/queue');
        $page->assertOk();
        $page->assertSee('Bring the filled-in rate worksheet.');
    }

    public function test_cancelling_a_booking_refunds_and_frees_the_slot(): void
    {
        $this->withFakeStripe();
        $user = User::factory()->create(['workos_id' => 'user_review_6']);
        $slot = ReviewSlot::open()->first();

        $this->actingAs($user)->post('/review/book', ['slot_id' => $slot->id]);
        $order = Order::where('user_id', $user->id)->first();

        event(new WebhookReceived([
            'type' => 'checkout.session.completed',
            'data' => ['object' => ['id' => 'chk_mock_c', 'metadata' => ['order_id' => (string) $order->id]]],
        ]));

        $review = Review::where('order_id', $order->id)->first();

        $response = $this->actingAs($user)->post('/billing/orders/'.$order->id.'/cancel');

        $response->assertRedirect('/billing');
        $response->assertSessionHas('status');

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('cancelled', $review->fresh()->status);
        $this->assertSame('open', $slot->fresh()->status);
        $this->assertNull($user->fresh()->activeReview());
    }

    public function test_a_failed_review_payment_frees_the_reserved_slot(): void
    {
        $this->withFakeStripe();
        $user = User::factory()->create(['workos_id' => 'user_review_7']);
        $slot = ReviewSlot::open()->first();

        $this->actingAs($user)->post('/review/book', ['slot_id' => $slot->id]);
        $order = Order::where('user_id', $user->id)->first();

        event(new WebhookReceived([
            'type' => 'payment_intent.payment_failed',
            'data' => ['object' => ['id' => 'pi_mock_fail', 'metadata' => ['order_id' => (string) $order->id]]],
        ]));

        $this->assertSame('failed', $order->fresh()->status);
        $this->assertSame('open', $slot->fresh()->status);
        $this->assertSame(0, Review::count());
    }

    public function test_cancelling_someone_elses_order_is_forbidden(): void
    {
        $this->withFakeStripe();
        $owner = User::factory()->create(['workos_id' => 'user_review_8']);
        $intruder = User::factory()->create(['workos_id' => 'user_intruder']);

        $this->actingAs($owner)->post('/billing/buy', ['product' => 'rate_review']);
        $order = Order::where('user_id', $owner->id)->first();

        $this->actingAs($intruder)->post('/billing/orders/'.$order->id.'/cancel')
            ->assertForbidden();

        $this->assertSame('pending', $order->fresh()->status);
    }
}
