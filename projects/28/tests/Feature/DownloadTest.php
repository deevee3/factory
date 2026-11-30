<?php

namespace Tests\Feature;

use App\Models\Download;
use App\Models\License;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\OwnPackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\TestCase;

/**
 * Downloads are tokenized and expire: the installer is served from storage
 * on our own machine, and a revoked, expired, or missing link is refused with
 * a message that tells the buyer what to do.
 */
class DownloadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OwnPackSeeder::class);
        Storage::fake('local');
    }

    private function payFor(User $user, Product $product, string $intent): License
    {
        event(new WebhookReceived([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_download',
                    'payment_intent' => $intent,
                    'metadata' => [
                        'user_id' => $user->id,
                        'product_id' => $product->id,
                        'amount_cents' => $product->price_cents,
                        'buyer_name' => 'Alex',
                        'buyer_email' => 'alex@example.com',
                    ],
                ],
            ],
        ]));

        return License::where('user_id', $user->id)->where('product_id', $product->id)->first();
    }

    private function issuedLicense(User $user, string $slug): License
    {
        $product = Product::where('slug', $slug)->first();
        $product->installer_file_path = 'ownpack/installer/'.$slug.'.zip';
        $product->save();

        Storage::put($product->installer_file_path, 'fake installer archive');

        return $this->payFor($user, $product, 'pi_test_download_'.$slug);
    }

    public function test_an_active_license_token_serves_the_installer_file(): void
    {
        $user = User::factory()->create();
        $license = $this->issuedLicense($user, 'starter-pack');

        $response = $this->actingAs($user)->get('/download/'.$license->download_token);

        $response->assertOk();
        $this->assertSame('fake installer archive', $response->getContent());
        $this->assertStringContainsString('starter-pack.zip', $response->headers->get('Content-Disposition'));
        $this->assertSame(1, Download::where('token', $license->download_token)->count());
    }

    public function test_a_download_is_recorded_as_a_license_event(): void
    {
        $user = User::factory()->create();
        $license = $this->issuedLicense($user, 'starter-pack');

        $this->actingAs($user)->get('/download/'.$license->download_token);

        $this->assertSame(['issued', 'downloaded'], $license->fresh()->events->pluck('event_type')->all());
    }

    public function test_an_expired_download_link_is_refused_with_the_expiry_date(): void
    {
        $user = User::factory()->create();
        $license = $this->issuedLicense($user, 'starter-pack');

        $download = $license->downloads->first();
        $download->update(['expires_at' => now()->subDay()]);

        $response = $this->actingAs($user)->get('/download/'.$license->download_token);

        $response->assertRedirect('/licenses');
        $response->assertSessionHas('error', 'This download link expired on '
            .Download::where('token', $license->download_token)->first()->expires_at->format('Y-m-d')
            .'. Ask an admin to reissue your license.');
    }

    public function test_a_revoked_license_refuses_the_download_immediately(): void
    {
        $user = User::factory()->create();
        $license = $this->issuedLicense($user, 'starter-pack');

        $license->revoke();

        $response = $this->actingAs($user)->get('/download/'.$license->download_token);

        $response->assertRedirect('/licenses');
        $response->assertSessionHas('error', 'License '.$license->license_key.' is revoked. Download access has been removed.');
    }

    public function test_a_product_with_no_installer_uploaded_tells_the_buyer_so(): void
    {
        $user = User::factory()->create();
        $product = Product::where('slug', 'ownpack-pilot')->first();
        $product->installer_file_path = null;
        $product->save();

        $license = $this->payFor($user, $product, 'pi_test_no_installer');

        $response = $this->actingAs($user)->get('/download/'.$license->download_token);

        $response->assertRedirect('/licenses');
        $response->assertSessionHas('error', 'No installer file has been published for OwnPack Pilot yet. Ask an admin to upload it.');
    }

    public function test_an_unknown_token_is_not_found(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/download/nosuchtoken');

        $response->assertRedirect('/licenses');
        $response->assertSessionHas('error', 'That download link does not exist. Check the link in your license email.');
    }

    public function test_reissuing_a_license_produces_a_new_working_link_and_closes_the_old_one(): void
    {
        $user = User::factory()->create();
        $license = $this->issuedLicense($user, 'starter-pack');
        $oldToken = $license->download_token;

        $reissued = $license->reissue((int) $user->id);
        $newToken = $reissued->download_token;

        $this->assertNotSame($oldToken, $newToken);
        $this->assertSame('active', $reissued->status);

        $this->actingAs($user)->get('/download/'.$newToken)->assertOk();

        $old = Download::where('token', $oldToken)->first();
        $this->assertNotNull($old);
        $this->assertTrue($old->expires_at->isPast());
    }
}
