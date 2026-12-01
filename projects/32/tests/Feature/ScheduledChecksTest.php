<?php

namespace Tests\Feature;

use App\Models\Check;
use App\Models\Target;
use Database\Seeders\TriggerRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Tests\Feature\Concerns\SignalTeardownUser;

class ScheduledChecksTest extends TestCase
{
    use SignalTeardownUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TriggerRuleSeeder::class);
    }

    public function test_the_scheduled_command_checks_every_active_target_of_a_pilot_account(): void
    {
        $paid = $this->makeUser(true);
        $otherPaid = $this->makeUser(true);

        Target::create([
            'user_id' => $paid->id,
            'url' => 'https://acme-checkout.example/checkout',
            'company' => 'Acme Checkout Co.',
            'recipient_name' => 'Ops Lead',
            'recipient_email' => 'ops@acme-checkout.example',
            'trigger_type' => 'broken_checkout_page',
            'status' => 'active',
        ]);

        Target::create([
            'user_id' => $otherPaid->id,
            'url' => 'https://beta-checkout.example/checkout',
            'company' => 'Beta Checkout Co.',
            'recipient_name' => 'Ops Lead',
            'recipient_email' => 'ops@beta-checkout.example',
            'trigger_type' => 'broken_checkout_page',
            'status' => 'active',
        ]);

        Http::fake(['*' => Http::response('<button>Continue to payment</button>')]);

        $this->artisan('app32:run-checks')->assertSuccessful();

        $this->assertSame(2, Check::count());
        $this->assertSame(['triggered', 'triggered'], Check::orderBy('id')->pluck('status')->all());
        $this->assertSame('trigger_found', Target::where('user_id', $paid->id)->first()->status);
    }

    public function test_the_scheduled_command_skips_free_accounts_and_inactive_targets(): void
    {
        $free = $this->makeUser();
        $paid = $this->makeUser(true);

        Target::create([
            'user_id' => $free->id,
            'url' => 'https://free-checkout.example/checkout',
            'company' => 'Free Co.',
            'recipient_name' => 'Person',
            'recipient_email' => 'person@free.example',
            'trigger_type' => 'broken_checkout_page',
            'status' => 'active',
        ]);

        Target::create([
            'user_id' => $paid->id,
            'url' => 'https://paused-checkout.example/checkout',
            'company' => 'Paused Co.',
            'recipient_name' => 'Person',
            'recipient_email' => 'person@paused.example',
            'trigger_type' => 'broken_checkout_page',
            'status' => 'paused',
        ]);

        Http::fake();

        $this->artisan('app32:run-checks')->assertSuccessful();

        $this->assertSame(0, Check::count());
    }

    public function test_the_schedule_lists_the_check_run_for_every_15_minutes(): void
    {
        Artisan::call('schedule:list');
        $schedule = Artisan::output();

        $this->assertStringContainsString('app32:run-checks', $schedule);
        $this->assertStringContainsString('15 * * * *', $schedule);
    }
}
