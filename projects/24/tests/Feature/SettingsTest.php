<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserSettings;
use Laravel\Cashier\Subscription;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    private function user(string $id): User
    {
        return User::create([
            'workos_id' => $id,
            'email' => $id.'@example.com',
            'name' => ucfirst($id),
        ]);
    }

    public function test_the_account_page_shows_the_workos_profile_read_only_with_plan_status(): void
    {
        $user = $this->user('settings_maya');
        $this->actingAs($user);

        $response = $this->get('/settings');

        $response->assertOk();
        $response->assertSee('Account');
        $response->assertSeeHtml('Plan: <strong>free</strong>');
        $response->assertSeeHtml('Subscription: <strong>none</strong>');
        $response->assertSee('settings_maya@example.com');
        $response->assertSeeHtml('value="settings_maya"');
        $response->assertSee('Sign out');
    }

    public function test_editing_the_display_name_persists_in_the_users_table(): void
    {
        $user = $this->user('settings_edit');
        $this->actingAs($user);

        $this->put('/settings', ['name' => 'Maya R.', 'plan' => 'free'])
            ->assertRedirect('/settings')
            ->assertSessionHas('status');

        $this->assertSame('Maya R.', User::find($user->id)->name);

        $this->get('/settings')
            ->assertOk()
            ->assertSeeHtml('value="Maya R."');
    }

    public function test_choosing_pilot_without_a_subscription_does_not_unlock_paid_features(): void
    {
        $user = $this->user('settings_wannabe_pilot');
        $this->actingAs($user);

        $this->put('/settings', ['name' => 'Maya', 'plan' => 'pilot'])
            ->assertRedirect('/settings');

        $settings = UserSettings::where('user_id', $user->id)->first();

        $this->assertSame('free', $settings->plan);
        $this->assertFalse($user->isPilot());

        $this->get('/settings')
            ->assertOk()
            ->assertSee('Pilot needs an active Stripe subscription');
    }

    public function test_a_pilot_member_sees_the_saved_card_export_links_on_the_account_page(): void
    {
        $user = $this->user('settings_pilot');

        // The plan comes from the real Stripe subscription record, which is
        // what syncPlan mirrors into serendipity_user_settings.
        Subscription::create([
            'user_id' => $user->id,
            'type' => 'default',
            'stripe_id' => 'sub_test_settings_pilot',
            'stripe_status' => 'active',
            'stripe_price' => 'price_test_pilot',
        ]);

        $this->actingAs($user);

        $response = $this->get('/settings');

        $response->assertOk();
        $response->assertSeeHtml('Plan: <strong>pilot</strong>');
        $response->assertSee('Export saved cards (CSV)');
        $response->assertSee('Export saved cards (JSON)');

        $this->assertTrue($user->isPilot());
    }
}
