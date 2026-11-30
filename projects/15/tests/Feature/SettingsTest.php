<?php

namespace Tests\Feature;

use App\Models\Action;
use App\Models\CalendarEvent;
use App\Models\Import;
use App\Models\InboxMessage;
use App\Models\Profile;
use App\Models\Rule;
use App\Models\Source;
use App\Models\User;
use App\Support\DemoData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_save_timezone_notifications_and_source_names(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'settings_user']);
        DemoData::seed($user);

        $source = Source::where('user_id', $user->id)->where('type', 'inbox')->first();

        $response = $this->actingAs($user)->put('/settings', [
            'name' => "D'Vaughn",
            'timezone' => 'America/New_York',
            'notifications' => ['email', 'digest'],
            'sources' => [$source->id => 'Work inbox'],
        ]);

        $response->assertRedirect('/settings');
        $response->assertSessionHas('status');

        $profile = Profile::where('user_id', $user->id)->first();

        $this->assertSame('America/New_York', $profile->timezone);
        $this->assertContains('email', $profile->notification_preferences);
        $this->assertSame("D'Vaughn", $user->refresh()->name);
        $this->assertSame('Work inbox', $source->refresh()->name);
        $this->assertSame('saved', Action::where('user_id', $user->id)->where('action_type', 'settings')->first()->status);
    }

    public function test_a_free_account_cannot_raise_its_own_import_limit(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'settings_user']);
        DemoData::seed($user);

        $this->actingAs($user)->put('/settings', [
            'name' => 'Free user',
            'timezone' => 'UTC',
            'import_limit' => 25,
        ]);

        $this->assertSame(1, Profile::where('user_id', $user->id)->first()->import_limit);
    }

    public function test_the_plan_limit_is_enforced_before_an_import_runs(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'quota_user']);
        $profile = $user->ensureProfile();

        $this->assertTrue($profile->hasImportQuota());

        Import::create([
            'user_id' => $user->id,
            'file_name' => 'inbox.csv',
            'file_type' => 'csv',
            'source_type' => 'inbox',
            'status' => 'imported',
            'rows_imported' => 1,
        ]);

        $this->assertFalse($profile->refresh()->hasImportQuota());

        Profile::where('user_id', $user->id)->update(['plan' => 'pro', 'import_limit' => null]);

        $this->assertTrue($user->ensureProfile()->refresh()->hasImportQuota());
    }

    public function test_resetting_demo_data_restores_the_seed_rows_for_that_user_only(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'reset_user']);
        DemoData::seed($user);

        $other = User::factory()->create(['workos_user_id' => 'other_user']);
        DemoData::seed($other);

        Rule::where('user_id', $user->id)->update(['enabled' => false]);
        $response = $this->actingAs($user)->post('/settings/reset-demo');

        $response->assertRedirect('/dashboard');

        $this->assertSame(4, Rule::where('user_id', $user->id)->count());
        $this->assertSame(3, CalendarEvent::where('user_id', $user->id)->count());
        $this->assertSame(4, InboxMessage::where('user_id', $user->id)->count());

        // The other account is untouched.
        $this->assertSame(4, Rule::where('user_id', $other->id)->where('enabled', true)->count());
    }
}
