<?php

namespace Tests\Feature;

use App\Models\ExportLog;
use App\Models\Item;
use App\Models\SavedItem;
use App\Models\User;
use Laravel\Cashier\Subscription;
use Tests\TestCase;

class SavedItemsTest extends TestCase
{
    private function userWithASavedCard(): array
    {
        $user = User::create([
            'workos_id' => 'workos_save',
            'email' => 'save@example.com',
            'name' => 'Saver',
        ]);

        $item = Item::baseDeck()[0];
        SavedItem::create(['user_id' => $user->id, 'item_id' => $item->id]);

        return [$user, $item];
    }

    private function pilot(User $user): void
    {
        Subscription::create([
            'user_id' => $user->id,
            'type' => 'default',
            'stripe_id' => 'sub_test_pilot',
            'stripe_status' => 'active',
            'stripe_price' => 'price_test_pilot',
        ]);

        $user->syncPlan();
    }

    public function test_the_saved_page_lists_saved_cards(): void
    {
        [$user, $item] = $this->userWithASavedCard();
        $this->actingAs($user);

        $response = $this->get('/saved');
        $response->assertOk();
        $response->assertSee($item->title);
        $response->assertSee('1 saved card');
    }

    public function test_a_saved_card_can_be_removed(): void
    {
        [$user] = $this->userWithASavedCard();
        $this->actingAs($user);

        $response = $this->delete(route('saved.destroy', SavedItem::first()->id));

        $response->assertRedirect('/saved');
        $this->assertSame(0, SavedItem::count());
    }

    public function test_exporting_saved_cards_requires_the_pilot_plan(): void
    {
        [$user] = $this->userWithASavedCard();
        $this->actingAs($user);

        $response = $this->get('/saved/export?format=csv');

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
        $this->assertSame(0, ExportLog::count());
    }

    public function test_a_pilot_member_exports_saved_cards_as_csv(): void
    {
        [$user, $item] = $this->userWithASavedCard();
        $this->pilot($user);
        $this->actingAs($user);

        $response = $this->get('/saved/export?format=csv');

        $response->assertOk();
        $response->assertHeader('Content-Disposition', 'attachment; filename="stumble-deck-saved.csv"');

        $csv = $response->getContent();
        $this->assertStringContainsString('category,title,description,why_unexpected,saved_at', $csv);
        $this->assertStringContainsString('"'.$item->category.'","'.$item->title.'"', $csv);

        $this->assertSame(1, ExportLog::count());
        $this->assertSame('saved_items', ExportLog::first()->export_type);
    }

    public function test_a_pilot_member_exports_saved_cards_as_json(): void
    {
        [$user, $item] = $this->userWithASavedCard();
        $this->pilot($user);
        $this->actingAs($user);

        $response = $this->get('/saved/export?format=json');

        $response->assertOk();

        $rows = json_decode($response->getContent(), true);
        $this->assertCount(1, $rows);
        $this->assertSame($item->title, $rows[0]['title']);
        $this->assertSame($item->why_unexpected, $rows[0]['why_unexpected']);
    }

    public function test_an_unexpected_format_falls_back_to_csv_instead_of_erroring(): void
    {
        [$user, $item] = $this->userWithASavedCard();
        $this->pilot($user);
        $this->actingAs($user);

        $response = $this->get('/saved/export?format=xlsx');

        $response->assertOk();
        $this->assertStringContainsString('"'.$item->title.'"', $response->getContent());
    }

    public function test_you_cannot_remove_someone_elses_saved_card(): void
    {
        $this->userWithASavedCard();
        $saved = SavedItem::first();

        $intruder = User::create(['workos_id' => 'workos_x', 'email' => 'x@example.com', 'name' => 'X']);
        $this->actingAs($intruder);

        $this->delete(route('saved.destroy', $saved->id))->assertForbidden();
        $this->assertSame(1, SavedItem::count());
    }
}
