<?php

namespace Tests\Feature;

use App\Models\AppSubscription;
use App\Models\FeelingLog;
use App\Models\Item;
use App\Models\Plan;
use App\Models\Swap;
use App\Models\User;
use App\Models\UserItem;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    public function test_the_settings_page_shows_the_plan_and_the_record_counts(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'maya', 'display_name' => 'Maya']);

        $response = $this->actingAs($user)->get('/settings');

        $response->assertOk();
        $response->assertSee('Maya');
        $response->assertSee('Plan:');
        $response->assertSee('Free');
    }

    public function test_the_display_name_can_be_updated(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'maya']);

        $response = $this->actingAs($user)->put('/settings', ['display_name' => 'Maya Chen']);

        $response->assertRedirect('/settings');
        $response->assertSessionHas('status');
        $this->assertSame('Maya Chen', User::first()->display_name);
    }

    public function test_deleting_personal_data_clears_app_records_but_keeps_the_account(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'maya']);
        $item = Item::where('name', 'Soda')->first();

        $this->actingAs($user)->post('/items/'.$item->id.'/save');
        $this->actingAs($user)->post('/items/'.$item->id.'/swap', ['swap_text' => 'Sparkling water']);
        $this->actingAs($user)->post('/plans', [
            'swap_id' => Swap::first()->id,
            'week_start' => '2026-12-02',
            'reminder_day' => 'monday',
        ]);
        $this->actingAs($user)->post('/feelings', [
            'swap_id' => Swap::first()->id,
            'energy' => 4,
            'digestion' => 4,
            'skin' => 4,
            'mood' => 4,
        ]);

        $response = $this->actingAs($user)->delete('/settings/data');

        $response->assertRedirect('/settings');
        $response->assertSessionHas('status');

        $this->assertSame(0, UserItem::count());
        $this->assertSame(0, Swap::count());
        $this->assertSame(0, Plan::count());
        $this->assertSame(0, FeelingLog::count());
        $this->assertSame(0, AppSubscription::count());
        $this->assertSame('free', User::first()->plan_status);
        $this->assertSame(1, User::count());
    }
}
