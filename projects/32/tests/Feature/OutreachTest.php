<?php

namespace Tests\Feature;

use App\Models\OutreachEvent;
use App\Models\Target;
use App\Models\User;
use App\Services\TeardownGenerator;
use App\Services\TriggerCheck;
use Database\Seeders\TriggerRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
use Tests\Feature\Concerns\SignalTeardownUser;

class OutreachTest extends TestCase
{
    use SignalTeardownUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TriggerRuleSeeder::class);
    }

    /**
     * A message in the queue for this user: the rule fires on a real fetch
     * (Http::fake) and the generator produces the draft, exactly as the app
     * does end to end.
     */
    private function queuedMessage($user): \App\Models\Message
    {
        $target = Target::create([
            'user_id' => $user->id,
            'url' => 'https://acme-checkout.example/checkout',
            'company' => 'Acme Checkout Co.',
            'recipient_name' => 'Ops Lead',
            'recipient_email' => 'ops@acme-checkout.example',
            'trigger_type' => 'broken_checkout_page',
        ]);

        Http::fake(['acme-checkout.example/*' => Http::response('<button>Continue to payment</button>')]);

        (new TriggerCheck())->run($target);

        return (new TeardownGenerator())->generateFromLatestTrigger($target)->messages()->first();
    }

    public function test_the_queue_shows_draft_messages_and_the_smtp_status(): void
    {
        $user = $this->makeUser(true);
        $this->actingAs($user);

        $message = $this->queuedMessage($user);

        $response = $this->get('/outreach');

        $response->assertOk();
        $response->assertSee('Draft');
        $response->assertSee('ops@acme-checkout.example');
        $response->assertSee('SMTP status');
        $response->assertSee('not configured');
        $response->assertSee('Export CSV');
        $this->assertSame('Draft', $message->status);
    }

    public function test_sending_without_smtp_configured_queues_the_message_and_names_the_missing_variables(): void
    {
        $user = $this->makeUser(true);
        $this->actingAs($user);

        $message = $this->queuedMessage($user);

        $response = $this->post('/outreach/'.$message->id.'/send');

        $response->assertRedirect('/outreach');
        $this->assertStringContainsString('SMTP is not configured', session('error'));
        $this->assertStringContainsString('SMTP_HOST', session('error'));
        $this->assertSame('Queued', $message->fresh()->status);
        $this->assertNotNull(OutreachEvent::where('message_id', $message->id)->where('action', 'queued')->first());
    }

    public function test_marking_sent_records_the_manual_send_in_app32_outreach_events(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $message = $this->queuedMessage($user);

        $response = $this->post('/outreach/'.$message->id.'/mark-sent');

        $response->assertRedirect('/outreach');
        $this->assertStringContainsString('Marked as sent', session('status'));

        $message->refresh();
        $this->assertSame('Sent', $message->status);
        $this->assertNotNull($message->sent_at);
        $this->assertNotNull(OutreachEvent::where('message_id', $message->id)->where('action', 'mark_sent')->first());
    }

    public function test_sending_through_smtp_marks_the_message_sent(): void
    {
        $user = $this->makeUser(true);
        $this->actingAs($user);

        config([
            'mail.mailers.smtp' => [
                'transport' => 'smtp',
                'host' => 'smtp.example.com',
                'port' => 587,
                'username' => 'outreach@example.com',
                'password' => 'test-password',
                'encryption' => 'tls',
            ],
        ]);

        Mail::fake();

        $message = $this->queuedMessage($user);

        $response = $this->post('/outreach/'.$message->id.'/send');

        $response->assertRedirect('/outreach');
        $this->assertStringContainsString('Message sent to ops@acme-checkout.example', session('status'));
        $this->assertSame('Sent', $message->fresh()->status);
        $this->assertNotNull(OutreachEvent::where('message_id', $message->id)->where('action', 'sent')->first());
    }

    public function test_a_failed_smtp_send_leaves_the_message_queued_and_reports_the_error(): void
    {
        $user = $this->makeUser(true);
        $this->actingAs($user);

        // Port 1 on localhost is not an SMTP server: the connect fails fast.
        config([
            'mail.mailers.smtp' => [
                'transport' => 'smtp',
                'host' => '127.0.0.1',
                'port' => 1,
                'username' => 'outreach@example.com',
                'password' => 'test-password',
            ],
        ]);

        $message = $this->queuedMessage($user);

        $response = $this->post('/outreach/'.$message->id.'/send');

        $response->assertRedirect('/outreach');
        $this->assertStringContainsString('SMTP send failed', session('error'));
        $this->assertSame('Queued', $message->fresh()->status);
        $this->assertNotNull(OutreachEvent::where('message_id', $message->id)->where('action', 'send_failed')->first());
    }

    public function test_a_free_account_can_edit_a_draft_but_not_send_or_export(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $message = $this->queuedMessage($user);

        $edit = $this->put('/outreach/'.$message->id, ['body' => 'Shortened teardown note for Acme.']);
        $edit->assertRedirect('/outreach');
        $this->assertSame('Shortened teardown note for Acme.', $message->fresh()->body);

        $send = $this->post('/outreach/'.$message->id.'/send');
        $send->assertRedirect('/outreach');
        $this->assertStringContainsString('Pilot feature', session('error'));
        $this->assertSame('Draft', $message->fresh()->status);
    }

    public function test_another_account_cannot_touch_a_message(): void
    {
        $owner = $this->makeUser(true);
        $intruder = $this->makeUser(true);

        $this->actingAs($owner);
        $message = $this->queuedMessage($owner);

        $this->actingAs($intruder);
        $response = $this->post('/outreach/'.$message->id.'/mark-sent');

        $response->assertRedirect('/outreach');
        $this->assertStringContainsString('belongs to another account', session('error'));
        $this->assertSame('Draft', $message->fresh()->status);
    }

    public function test_csv_export_is_blocked_for_a_free_account_with_the_reason_in_the_file(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $this->queuedMessage($user);

        $response = $this->get('/outreach/export');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Export blocked', $response->getContent());
        $this->assertStringContainsString('Pilot feature', $response->getContent());
    }

    public function test_csv_export_contains_the_queue_for_a_pilot_account(): void
    {
        $user = $this->makeUser(true);
        $this->actingAs($user);

        $message = $this->queuedMessage($user);
        $this->post('/outreach/'.$message->id.'/mark-sent');

        $response = $this->get('/outreach/export');

        $response->assertOk();
        $csv = $response->getContent();
        $this->assertStringContainsString('"company","url","recipient","trigger_type","status","sent_at","body"', $csv);
        $this->assertStringContainsString('"Acme Checkout Co."', $csv);
        $this->assertStringContainsString('"Sent"', $csv);
        $this->assertNotNull(OutreachEvent::where('message_id', $message->id)->where('action', 'exported')->first());
    }
}
