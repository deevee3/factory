<?php

namespace Tests\Feature;

use App\Models\FeelingLog;
use App\Models\Item;
use App\Models\Swap;
use App\Models\User;
use Tests\TestCase;

class TrackerTest extends TestCase
{
    private function userWithSwap(): User
    {
        $user = User::factory()->create(['workos_user_id' => 'maya']);
        $item = Item::where('name', 'Breakfast cereal')->first();

        $this->actingAs($user)->post('/items/'.$item->id.'/swap', ['swap_text' => 'Oats or eggs']);

        return $user;
    }

    public function test_a_feeling_log_is_stored_with_the_prd_fields(): void
    {
        $user = $this->userWithSwap();

        $response = $this->actingAs($user)->post('/feelings', [
            'swap_id' => Swap::first()->id,
            'energy' => 4,
            'digestion' => 3,
            'skin' => 2,
            'mood' => 5,
            'note' => 'Two days in, less afternoon slump',
        ]);

        $response->assertRedirect('/tracker');
        $response->assertSessionHas('status');

        $log = FeelingLog::first();
        $this->assertNotNull($log);
        $this->assertSame(4, $log->energy);
        $this->assertSame('Two days in, less afternoon slump', $log->note);
        $this->assertSame(3.5, $log->average());
    }

    public function test_feeling_values_must_be_between_1_and_5(): void
    {
        $user = $this->userWithSwap();

        $response = $this->actingAs($user)->post('/feelings', [
            'swap_id' => Swap::first()->id,
            'energy' => 9,
            'digestion' => 3,
            'skin' => 2,
            'mood' => 5,
        ]);

        $response->assertSessionHasErrors('energy');
        $this->assertSame(0, FeelingLog::count());
    }

    public function test_a_free_account_is_limited_to_three_feeling_logs(): void
    {
        $user = $this->userWithSwap();
        $swapId = Swap::first()->id;

        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($user)->post('/feelings', [
                'swap_id' => $swapId,
                'energy' => 3,
                'digestion' => 3,
                'skin' => 3,
                'mood' => 3,
            ]);
        }

        $this->actingAs($user)->post('/feelings', [
            'swap_id' => $swapId,
            'energy' => 4,
            'digestion' => 4,
            'skin' => 4,
            'mood' => 4,
        ])->assertRedirect('/billing')->assertSessionHas('error');

        $this->assertSame(3, FeelingLog::count());
    }

    public function test_the_tracker_page_lists_the_saved_logs(): void
    {
        $user = $this->userWithSwap();

        $this->actingAs($user)->post('/feelings', [
            'swap_id' => Swap::first()->id,
            'energy' => 4,
            'digestion' => 3,
            'skin' => 2,
            'mood' => 5,
            'note' => 'Better sleep',
        ]);

        $response = $this->actingAs($user)->get('/tracker');

        $response->assertOk();
        $response->assertSee('Oats or eggs');
        $response->assertSee('Better sleep');
    }
}
