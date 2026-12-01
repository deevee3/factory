<?php

namespace Tests\Feature;

use App\Models\Check;
use App\Models\Target;
use Database\Seeders\TriggerRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Tests\Feature\Concerns\SignalTeardownUser;

class TargetTest extends TestCase
{
    use SignalTeardownUser;

    public function test_a_free_account_can_save_one_manual_target(): void
    {
        $this->seed(TriggerRuleSeeder::class);
        $user = $this->makeUser();
        $this->actingAs($user);

        $response = $this->post('/targets', [
            'company' => 'North Wind Books',
            'url' => 'https://northwind.example/checkout',
            'recipient_name' => 'Maya',
            'recipient_email' => 'maya@northwind.example',
            'trigger_type' => 'broken_checkout_page',
            'evidence_note' => 'No shipping estimate before the payment button',
        ]);

        $response->assertRedirect('/targets');
        $this->assertNotNull(session('status'));

        $target = Target::where('user_id', $user->id)->first();
        $this->assertNotNull($target);
        $this->assertSame('North Wind Books', $target->company);
        $this->assertSame('broken_checkout_page', $target->trigger_type);

        $page = $this->get('/targets');
        $page->assertSee('North Wind Books');
        $page->assertSee('maya@northwind.example');
    }

    public function test_a_free_account_is_blocked_from_a_second_target_with_the_plan_reason(): void
    {
        $this->seed(TriggerRuleSeeder::class);
        $user = $this->makeUser();
        $this->actingAs($user);

        Target::create([
            'user_id' => $user->id,
            'url' => 'https://first.example/checkout',
            'company' => 'First Co.',
            'recipient_name' => 'First Person',
            'recipient_email' => 'first@first.example',
            'trigger_type' => 'broken_checkout_page',
        ]);

        $response = $this->post('/targets', [
            'company' => 'Second Co.',
            'url' => 'https://second.example/checkout',
            'recipient_name' => 'Second Person',
            'recipient_email' => 'second@second.example',
            'trigger_type' => 'broken_checkout_page',
        ]);

        $response->assertRedirect('/targets');
        $this->assertStringContainsString('manual target', session('error'));
        $this->assertSame(1, Target::where('user_id', $user->id)->count());
    }

    public function test_a_pilot_account_can_save_more_than_one_target(): void
    {
        $this->seed(TriggerRuleSeeder::class);
        $user = $this->makeUser(true);
        $this->actingAs($user);

        foreach (['a', 'b', 'c'] as $letter) {
            $this->post('/targets', [
                'company' => 'Target '.$letter,
                'url' => 'https://'.$letter.'.example/checkout',
                'recipient_name' => 'Person '.$letter,
                'recipient_email' => $letter.'@example.com',
                'trigger_type' => 'broken_checkout_page',
            ])->assertRedirect('/targets');
        }

        $this->assertSame(3, Target::where('user_id', $user->id)->count());
    }

    public function test_a_target_needs_a_valid_url_and_recipient_email(): void
    {
        $this->seed(TriggerRuleSeeder::class);
        $user = $this->makeUser(true);
        $this->actingAs($user);

        $response = $this->post('/targets', [
            'company' => 'Broken Co.',
            'url' => 'not-a-url',
            'recipient_name' => 'Person',
            'recipient_email' => 'not-an-email',
            'trigger_type' => 'broken_checkout_page',
        ]);

        $response->assertSessionHas('errors');
        $this->assertSame(0, Target::count());
    }

    public function test_running_a_check_stores_the_evidence_in_app32_checks(): void
    {
        $this->seed(TriggerRuleSeeder::class);
        $user = $this->makeUser(true);
        $this->actingAs($user);

        $target = Target::create([
            'user_id' => $user->id,
            'url' => 'https://acme-checkout.example/checkout',
            'company' => 'Acme Checkout Co.',
            'recipient_name' => 'Ops Lead',
            'recipient_email' => 'ops@acme-checkout.example',
            'trigger_type' => 'broken_checkout_page',
        ]);

        Http::fake(['acme-checkout.example/*' => Http::response('<button>Continue to payment</button>')]);

        $response = $this->post('/targets/'.$target->id.'/check');

        $response->assertRedirect('/targets');
        $this->assertStringContainsString('trigger found', session('status'));

        $check = Check::where('target_id', $target->id)->latest('id')->first();
        $this->assertNotNull($check);
        $this->assertSame('triggered', $check->status);
        $this->assertSame('trigger_found', $target->fresh()->status);
    }

    public function test_another_account_cannot_run_a_check_on_someone_elses_target(): void
    {
        $this->seed(TriggerRuleSeeder::class);

        $owner = $this->makeUser(true);
        $intruder = $this->makeUser(true);
        $target = Target::create([
            'user_id' => $owner->id,
            'url' => 'https://acme-checkout.example/checkout',
            'company' => 'Acme Checkout Co.',
            'recipient_name' => 'Ops Lead',
            'recipient_email' => 'ops@acme-checkout.example',
            'trigger_type' => 'broken_checkout_page',
        ]);

        $this->actingAs($intruder);

        Http::fake(['acme-checkout.example/*' => Http::response('<button>Continue to payment</button>')]);

        $response = $this->post('/targets/'.$target->id.'/check');

        $response->assertRedirect('/targets');
        $this->assertStringContainsString('belongs to another account', session('error'));
        $this->assertSame(0, Check::where('target_id', $target->id)->count());
    }
}
