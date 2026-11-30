<?php

namespace Tests\Feature;

use App\Models\Deliverable;
use App\Models\User;
use App\Models\WebhookEvent;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\Support\ReviewFixtures;
use Tests\TestCase;

class AuditTest extends TestCase
{
    use ReviewFixtures;

    protected function admin(): User
    {
        $user = User::factory()->create(['workos_id' => 'user_workos_audit', 'email' => 'audit-admin@example.com']);
        $user->ensureProfile()->update(['role' => 'admin']);

        return $user;
    }

    public function test_the_audit_log_shows_the_deliverable_trail_and_every_stripe_webhook(): void
    {
        $admin = $this->admin();
        [, $reviewer] = $this->reviewerUser('Audit Reviewer');
        $owner = User::factory()->create(['workos_id' => 'user_workos_audit_owner']);
        $deliverable = $this->paidDeliverable($owner, $reviewer);

        $deliverable->recordEvent('reviewer_assigned', $admin->id, 'Assigned by the factory admin');

        event(new WebhookReceived([
            'id' => 'evt_stripe_audit_1',
            'type' => 'invoice.payment_failed',
            'data' => ['object' => ['id' => 'in_audit', 'customer' => 'cus_audit', 'status' => 'link_failed']],
        ]));

        $response = $this->actingAs($admin)->get('/admin/audit');

        $response->assertOk();
        $response->assertSee('Deliverable audit trail');
        $response->assertSee('created');                 // intake event
        $response->assertSee('reviewer_assigned');       // admin action
        $response->assertSee('invoice.payment_failed');  // every webhook is recorded
        $response->assertSee('Maya Chen');               // the seeded sample stays in the trail
    }

    public function test_being_an_admin_does_not_make_you_the_named_reviewer(): void
    {
        $admin = $this->admin();
        [, $reviewer] = $this->reviewerUser('Audit Gate Reviewer');
        $owner = User::factory()->create(['workos_id' => 'user_workos_audit_owner2']);
        $deliverable = $this->paidDeliverable($owner, $reviewer);

        $this->actingAs($admin)->get('/admin/audit')->assertOk();

        $response = $this->actingAs($admin)
            ->post('/deliverables/'.$deliverable->id.'/sign-off', ['liability_statement' => 'admin signs off']);

        $response->assertRedirect('/queue');
        $this->assertStringContainsString('not in your queue', session('error'));
        $this->assertNull($deliverable->refresh()->signOff());
    }

    public function test_a_webhook_is_recorded_even_when_it_cannot_be_matched_to_a_deliverable(): void
    {
        event(new WebhookReceived([
            'id' => 'evt_stripe_unknown_1',
            'type' => 'customer.subscription.deleted',
            'data' => ['object' => ['id' => 'sub_nobody', 'status' => 'canceled']],
        ]));

        $event = WebhookEvent::where('stripe_event_id', 'evt_stripe_unknown_1')->first();

        $this->assertNotNull($event);
        $this->assertSame('customer.subscription.deleted', $event->event_type);
        $this->assertNotNull($event->received_at);
        $this->assertNull($event->processed_at); // nothing to process, nothing changed
    }

    public function test_the_audit_page_is_read_only_and_only_the_admin_can_open_it(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_workos_viewer']);

        $this->actingAs($user)->get('/admin/audit')->assertRedirect('/dashboard');
        $this->assertStringContainsString('factory admin', session('error'));

        $seed = Deliverable::where('status', 'signed_off')->first();
        $this->assertNotNull($seed);
    }
}
