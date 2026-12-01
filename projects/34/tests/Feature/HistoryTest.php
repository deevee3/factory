<?php

namespace Tests\Feature;

use App\Models\FeelingLog;
use App\Models\Item;
use App\Models\Swap;
use App\Models\User;
use App\Models\UserItem;
use Tests\TestCase;

class HistoryTest extends TestCase
{
    private function userWithHistory(string $workosId = 'maya'): User
    {
        $user = User::factory()->create(['workos_user_id' => $workosId]);
        $items = Item::whereIn('name', ['Soda', 'Breakfast cereal', 'Deli meat'])->get();

        foreach ($items as $item) {
            $this->actingAs($user)->post('/items/'.$item->id.'/save');
        }

        $this->actingAs($user)->post('/items/'.$items[0]->id.'/swap', ['swap_text' => 'Sparkling water']);
        $this->actingAs($user)->post('/feelings', [
            'swap_id' => Swap::first()->id,
            'energy' => 4,
            'digestion' => 4,
            'skin' => 3,
            'mood' => 4,
        ]);

        return $user;
    }

    public function test_history_lists_saved_items_swaps_and_logs(): void
    {
        $user = $this->userWithHistory();

        $response = $this->actingAs($user)->get('/history');

        $response->assertOk();
        $response->assertSee('Saved items');
        $response->assertSee('Soda');
        $response->assertSee('Swaps');
        $response->assertSee('Sparkling water');
        $response->assertSee('Feeling logs');
    }

    public function test_history_can_be_filtered_by_item_flag_and_date(): void
    {
        $user = $this->userWithHistory();

        $byItem = $this->actingAs($user)->get('/history?item=soda');
        $byItem->assertOk();
        $byItem->assertSee('Soda');
        $byItem->assertDontSee('Deli meat');

        $byFlag = $this->actingAs($user)->get('/history?flag=plastic+packaging');
        $byFlag->assertOk();
        $byFlag->assertSee('Soda');
        $byFlag->assertDontSee('Breakfast cereal');

        $future = $this->actingAs($user)->get('/history?since='.now()->addDay()->toDateString());
        $future->assertOk();
        $future->assertSee('Nothing saved');
    }

    public function test_a_saved_item_can_be_deleted_by_its_owner(): void
    {
        $user = $this->userWithHistory();
        $saved = UserItem::where('user_id', $user->id)->first();

        $this->actingAs($user)->delete('/history/saved/'.$saved->id)->assertRedirect('/history');

        $this->assertSame(2, UserItem::count());
    }

    public function test_a_feeling_log_can_be_deleted_by_its_owner(): void
    {
        $user = $this->userWithHistory();
        $log = FeelingLog::where('user_id', $user->id)->first();

        $this->actingAs($user)->delete('/history/logs/'.$log->id)->assertRedirect('/history');

        $this->assertSame(0, FeelingLog::count());
    }

    public function test_another_account_cannot_delete_someone_else_s_records(): void
    {
        $owner = $this->userWithHistory('owner');
        $intruder = User::factory()->create(['workos_user_id' => 'intruder']);
        $saved = UserItem::where('user_id', $owner->id)->first();

        $this->actingAs($intruder)->delete('/history/saved/'.$saved->id)
            ->assertRedirect('/history')
            ->assertSessionHas('error');

        $this->assertSame(3, UserItem::count());
    }
}
