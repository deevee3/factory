<?php

namespace Tests\Feature;

use App\Models\AdminAction;
use App\Models\License;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserRole;
use Database\Seeders\OwnPackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\TestCase;

/**
 * Admin access is the configured admin only: catalog editing, license
 * revocation, app settings, and the audit trail.
 */
class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OwnPackSeeder::class);
        Storage::fake('local');
    }

    private function admin(): User
    {
        return User::factory()->create(['email' => config('ownpack.admin_email')]);
    }

    public function test_a_signed_in_non_admin_is_refused_by_the_admin_pages(): void
    {
        $user = User::factory()->create(['email' => 'someone@example.com']);

        foreach (['/admin/catalog', '/admin/licenses', '/admin/settings', '/admin/audit'] as $path) {
            $this->actingAs($user)->get($path)->assertForbidden();
        }

        $this->actingAs($user)->post('/admin/catalog', [
            'name' => 'Anything',
            'kind' => 'starter_pack',
            'price_cents' => 100,
        ])->assertForbidden();

        $this->assertSame(0, Product::where('slug', 'anything')->count());
    }

    public function test_the_configured_admin_can_open_the_admin_catalog_and_create_a_product(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post('/admin/catalog', [
            'name' => 'OwnPack Companion',
            'kind' => 'starter_pack',
            'price_cents' => 14900,
            'description' => 'Extra local tools',
            'system_requirements' => 'macOS 13+',
        ]);

        $response->assertRedirect('/admin/catalog');
        $response->assertSessionHas('status');

        $product = Product::where('slug', 'ownpack-companion')->first();
        $this->assertNotNull($product);
        $this->assertSame(14900, $product->price_cents);
        $this->assertFalse($product->is_published);

        $action = AdminAction::latest('id')->first();
        $this->assertSame('product_created', $action->action);
        $this->assertSame($admin->id, $action->admin_user_id);
    }

    public function test_publishing_a_product_makes_it_visible_in_the_public_catalog(): void
    {
        $admin = $this->admin();
        $product = Product::create([
            'name' => 'Later Pack',
            'slug' => 'later-pack',
            'kind' => 'starter_pack',
            'price_cents' => 100,
            'license_type' => 'one_time',
            'is_published' => false,
        ]);

        $this->actingAs($admin)->post('/admin/catalog/'.$product->id.'/publish')->assertRedirect();
        $this->assertTrue($product->fresh()->is_published);

        $this->get('/catalog')->assertSee('Later Pack');
    }

    public function test_editing_a_product_is_recorded_in_the_audit_trail(): void
    {
        $admin = $this->admin();
        $product = Product::where('slug', 'starter-pack')->first();

        $response = $this->actingAs($admin)->put('/admin/catalog/'.$product->id, [
            'name' => 'OwnPack Starter Pack v2',
            'kind' => 'starter_pack',
            'price_cents' => 12900,
            'description' => 'Renamed pack',
            'is_published' => 1,
        ]);

        $response->assertRedirect('/admin/catalog');

        $fresh = $product->fresh();
        $this->assertSame(12900, $fresh->price_cents);
        $this->assertTrue($fresh->is_published);
        $this->assertSame('product_updated', AdminAction::latest('id')->first()->action);
    }

    public function test_an_uploaded_installer_is_stored_locally_and_recorded_on_the_product(): void
    {
        $admin = $this->admin();
        $product = Product::where('slug', 'starter-pack')->first();

        $response = $this->actingAs($admin)->post('/admin/catalog/'.$product->id.'/installer', [
            'installer' => UploadedFile::fake()->create('ownpack-starter-pack.zip', 64),
        ]);

        $response->assertRedirect('/admin/catalog');

        $path = $product->fresh()->installer_file_path;
        $this->assertNotNull($path);
        Storage::assertExists($path);
        $this->assertSame('installer_uploaded', AdminAction::latest('id')->first()->action);
    }

    public function test_revoking_a_license_from_admin_closes_download_access_and_is_recorded(): void
    {
        $admin = $this->admin();
        $buyer = User::factory()->create(['email' => 'buyer@example.com']);
        $product = Product::where('slug', 'starter-pack')->first();

        event(new WebhookReceived([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_admin',
                    'payment_intent' => 'pi_test_admin',
                    'metadata' => [
                        'user_id' => $buyer->id,
                        'product_id' => $product->id,
                        'amount_cents' => 9900,
                        'buyer_name' => 'Buyer',
                        'buyer_email' => 'buyer@example.com',
                    ],
                ],
            ],
        ]));

        $license = License::where('user_id', $buyer->id)->first();

        $response = $this->actingAs($admin)->post('/admin/licenses/'.$license->id.'/revoke');

        $response->assertRedirect('/admin/licenses');
        $this->assertSame('revoked', $license->fresh()->status);
        $this->assertSame(['issued', 'revoked'], $license->fresh()->events->pluck('event_type')->all());
        $this->assertSame('license_revoked', AdminAction::latest('id')->first()->action);

        $this->actingAs($buyer)->get('/download/'.$license->download_token)
            ->assertRedirect('/licenses')
            ->assertSessionHas('error', 'License '.$license->license_key.' is revoked. Download access has been removed.');
    }

    public function test_admin_settings_are_saved_and_grant_the_admin_role_to_that_user(): void
    {
        $admin = $this->admin();
        $futureAdmin = User::factory()->create(['email' => 'newadmin@example.com']);

        $response = $this->actingAs($admin)->put('/admin/settings', [
            'stripe_product_starter_pack' => 'prod_ownpack_starter_pack_real',
            'stripe_price_starter_pack' => 'price_ownpack_starter_pack_real',
            'stripe_product_pilot' => 'prod_ownpack_pilot_real',
            'stripe_price_pilot' => 'price_ownpack_pilot_real',
            'download_expiry_days' => 30,
            'admin_email' => 'newadmin@example.com',
        ]);

        $response->assertRedirect('/admin/settings');
        $this->assertSame('30', Setting::value('download_expiry_days'));
        $this->assertSame('price_ownpack_pilot_real', Setting::value('stripe_price_pilot'));
        $this->assertTrue(UserRole::hasRole($futureAdmin, 'admin'));
        $this->assertTrue($futureAdmin->isAdmin());
        $this->assertSame('settings_updated', AdminAction::latest('id')->first()->action);
    }

    public function test_the_download_expiry_setting_controls_how_long_a_link_stays_open(): void
    {
        $admin = $this->admin();
        Setting::put('download_expiry_days', '2');

        $buyer = User::factory()->create(['email' => 'buyer2@example.com']);
        $product = Product::where('slug', 'starter-pack')->first();

        $license = License::issue($buyer, $product);

        $this->assertSame(
            now()->addDays(2)->format('Y-m-d'),
            $license->downloads->first()->expires_at->format('Y-m-d')
        );
    }
}
