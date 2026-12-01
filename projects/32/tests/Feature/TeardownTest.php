<?php

namespace Tests\Feature;

use App\Models\Target;
use App\Models\Teardown;
use Database\Seeders\TriggerRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Tests\Feature\Concerns\SignalTeardownUser;

class TeardownTest extends TestCase
{
    use SignalTeardownUser;

    protected function setUp(): void
    {
        parent::setUp();

        // The checks and teardowns only work against the app's real rule rows.
        $this->seed(TriggerRuleSeeder::class);
    }

    private function triggeredTarget($user): Target
    {
        $target = Target::create([
            'user_id' => $user->id,
            'url' => 'https://acme-checkout.example/checkout',
            'company' => 'Acme Checkout Co.',
            'recipient_name' => 'Ops Lead',
            'recipient_email' => 'ops@acme-checkout.example',
            'trigger_type' => 'broken_checkout_page',
        ]);

        Http::fake(['acme-checkout.example/*' => Http::response(
            '<h1>Checkout</h1><button>Continue to payment</button>'
        )]);

        $this->post('/targets/'.$target->id.'/check');

        return $target->fresh();
    }

    public function test_a_free_account_cannot_generate_a_teardown_and_is_told_why(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $target = $this->triggeredTarget($user);

        $response = $this->post('/teardowns/generate', ['target_id' => $target->id]);

        $response->assertRedirect('/teardowns');
        $this->assertStringContainsString('Pilot feature', session('error'));
        $this->assertSame(0, Teardown::count());
    }

    public function test_a_pilot_account_generates_a_teardown_and_queues_the_message(): void
    {
        $user = $this->makeUser(true);
        $this->actingAs($user);

        $target = $this->triggeredTarget($user);

        $response = $this->post('/teardowns/generate', ['target_id' => $target->id]);

        $response->assertRedirect('/teardowns');
        $this->assertStringContainsString('Teardown generated', session('status'));

        $teardown = Teardown::where('target_id', $target->id)->first();
        $this->assertNotNull($teardown);
        $this->assertStringContainsString('Continue to payment', $teardown->issue);
        $this->assertStringContainsString("'continue to payment' appears at character", $teardown->evidence);
        $this->assertSame('Show shipping cost above the "Continue to payment" button.', $teardown->fix);
        $this->assertSame('+5-10% checkout completion', $teardown->estimated_impact);
        $this->assertSame('Unexpected shipping cost causes checkout abandonment.', $teardown->why_it_matters);

        $message = $teardown->messages()->first();
        $this->assertNotNull($message);
        $this->assertSame('Draft', $message->status);
        $this->assertStringContainsString('Hi Ops,', $message->body);
        $this->assertStringContainsString('I noticed Acme Checkout Co.', $message->body);
        $this->assertStringContainsString('Fix: Show shipping cost above', $message->body);
        $this->assertStringContainsString('Reply if you want the full teardown.', $message->body);

        $page = $this->get('/teardowns');
        $page->assertSee('Checkout page contains');
        $page->assertSee('Generated');
    }

    public function test_generating_without_a_triggered_check_reports_the_missing_evidence(): void
    {
        $user = $this->makeUser(true);
        $this->actingAs($user);

        $target = Target::create([
            'user_id' => $user->id,
            'url' => 'https://quiet.example/checkout',
            'company' => 'Quiet Co.',
            'recipient_name' => 'Person',
            'recipient_email' => 'person@quiet.example',
            'trigger_type' => 'broken_checkout_page',
        ]);

        Http::fake(['quiet.example/*' => Http::response('<p>Shipping cost: $4.00 — shipping options at checkout</p><button>Continue to payment</button>')]);
        $this->post('/targets/'.$target->id.'/check');

        $response = $this->post('/teardowns/generate', ['target_id' => $target->id]);

        $response->assertRedirect('/teardowns');
        $this->assertStringContainsString('No triggered check', session('error'));
        $this->assertSame(0, Teardown::count());
    }

    public function test_generating_for_another_account_is_rejected(): void
    {
        $owner = $this->makeUser(true);
        $intruder = $this->makeUser(true);

        $this->actingAs($owner);
        $target = $this->triggeredTarget($owner);

        $this->actingAs($intruder);
        $response = $this->post('/teardowns/generate', ['target_id' => $target->id]);

        $response->assertRedirect('/teardowns');
        $this->assertStringContainsString('belongs to your account', session('error'));
        $this->assertSame(0, Teardown::count());
    }
}
