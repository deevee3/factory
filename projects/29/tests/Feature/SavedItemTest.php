<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Save;
use App\Models\User;
use Tests\TestCase;

class SavedItemTest extends TestCase
{
    public function test_a_guest_cannot_save_an_item(): void
    {
        $item = Item::orderBy('id')->first();

        $response = $this->post(route('items.save', $item));

        $response->assertRedirect('/login');
        $this->assertSame(0, Save::count());
    }

    public function test_saving_an_item_writes_a_row_for_the_signed_in_user(): void
    {
        $user = User::factory()->create();
        $item = Item::orderBy('id')->first();

        $response = $this->actingAs($user)->post(route('items.save', $item));

        $response->assertRedirect(route('items.show', $item));
        $response->assertSessionHas('status');

        $this->assertSame(1, Save::count());
        $save = Save::first();
        $this->assertSame($user->id, $save->user_id);
        $this->assertSame($item->id, $save->item_id);

        $this->actingAs($user)->get('/saved')->assertOk()->assertSee($item->name);
    }

    public function test_saving_twice_does_not_create_two_rows(): void
    {
        $user = User::factory()->create();
        $item = Item::orderBy('id')->first();

        $this->actingAs($user)->post(route('items.save', $item));
        $this->actingAs($user)->post(route('items.save', $item));

        $this->assertSame(1, Save::count());
    }

    public function test_removing_a_save_deletes_the_row(): void
    {
        $user = User::factory()->create();
        $item = Item::orderBy('id')->first();

        $this->actingAs($user)->post(route('items.save', $item));
        $save = Save::first();

        $response = $this->actingAs($user)->delete(route('saved.remove', $save));

        $response->assertRedirect('/saved');
        $this->assertSame(0, Save::count());
    }
}
