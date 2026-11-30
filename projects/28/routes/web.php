<?php

use App\Http\Controllers\AdminAuditController;
use App\Http\Controllers\AdminCatalogController;
use App\Http\Controllers\AdminLicenseController;
use App\Http\Controllers\AdminSettingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\LicenseController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public pages
|--------------------------------------------------------------------------
|
| Anyone can read the pitch, the catalog, and a product page. Buying,
| licenses, downloads, and admin need a WorkOS (Albert Pass) session;
| bootstrap/app.php sends guests to /login.
|
*/

Route::get('/', function () {
    $products = App\Models\Product::published()->orderBy('kind')->get();
    $starterPack = $products->firstWhere('kind', 'starter_pack');

    return view('welcome', [
        'starterPack' => $starterPack,
        'pilot' => $products->firstWhere('kind', 'pilot'),
        'ctaLabel' => App\Models\Rule::value('cta', config('ownpack.cta_label')),
        'pilotCtaLabel' => App\Models\Rule::value('pilot_cta', config('ownpack.pilot_cta_label')),
        'trustLabel' => App\Models\Rule::value('trust', config('ownpack.trust_label')),
        'tools' => $starterPack ? $starterPack->tools : collect(),
    ]);
})->name('home');

Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/catalog/{slug}', [CatalogController::class, 'show'])->name('product.show');

/*
|--------------------------------------------------------------------------
| Sign in (shared Albert Pass WorkOS application)
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
|--------------------------------------------------------------------------
| The app
|--------------------------------------------------------------------------
|
| Stripe's webhook endpoint (POST /stripe/webhook) is registered by
| Cashier; OwnPack's order/license handling listens to WebhookReceived in
| AppServiceProvider.
|
*/

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::post('/billing/refund', [BillingController::class, 'refund'])->name('billing.refund');

    // Pilot sign-up: collect the buyer, then Stripe Checkout for $49.
    Route::get('/pilot', [CheckoutController::class, 'pilot'])->name('pilot');
    Route::post('/pilot', [CheckoutController::class, 'pilotSignup'])->name('pilot.signup');

    // One-time Stripe Checkout for a published product.
    Route::get('/checkout/success', [CheckoutController::class, 'success'])->name('checkout.success');
    Route::get('/checkout/cancel', [CheckoutController::class, 'cancel'])->name('checkout.cancel');
    Route::post('/checkout/{product}', [CheckoutController::class, 'buy'])->name('checkout.buy');

    // License account and the tokenized, expiring installer download.
    Route::get('/licenses', [LicenseController::class, 'index'])->name('licenses.index');
    Route::get('/download/{token}', [DownloadController::class, 'download'])->name('download');

    // Admin: catalog, licenses, settings, audit. Only the configured admin.
    Route::middleware('admin')->group(function () {
        Route::get('/admin/catalog', [AdminCatalogController::class, 'index'])->name('admin.catalog.index');
        Route::post('/admin/catalog', [AdminCatalogController::class, 'store'])->name('admin.catalog.store');
        Route::put('/admin/catalog/{product}', [AdminCatalogController::class, 'update'])->name('admin.catalog.update');
        Route::post('/admin/catalog/{product}/publish', [AdminCatalogController::class, 'publish'])->name('admin.catalog.publish');
        Route::post('/admin/catalog/{product}/tools', [AdminCatalogController::class, 'addTool'])->name('admin.catalog.tool');
        Route::post('/admin/catalog/{product}/installer', [AdminCatalogController::class, 'uploadInstaller'])->name('admin.catalog.installer');
        Route::delete('/admin/catalog/{product}', [AdminCatalogController::class, 'destroy'])->name('admin.catalog.destroy');

        Route::get('/admin/licenses', [AdminLicenseController::class, 'index'])->name('admin.licenses.index');
        Route::post('/admin/licenses/{license}/revoke', [AdminLicenseController::class, 'revoke'])->name('admin.licenses.revoke');
        Route::post('/admin/licenses/{license}/refund', [AdminLicenseController::class, 'refund'])->name('admin.licenses.refund');
        Route::post('/admin/licenses/{license}/reissue', [AdminLicenseController::class, 'reissue'])->name('admin.licenses.reissue');

        Route::get('/admin/settings', [AdminSettingController::class, 'index'])->name('admin.settings.index');
        Route::put('/admin/settings', [AdminSettingController::class, 'update'])->name('admin.settings.update');

        Route::get('/admin/audit', [AdminAuditController::class, 'index'])->name('admin.audit.index');
    });
});
