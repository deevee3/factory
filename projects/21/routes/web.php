<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ArtifactController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CreatorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SettingsController;
use App\Models\Artifact;
use App\Models\Rule;
use Illuminate\Support\Facades\Route;

/*
 * Public pages: the landing page and the marketplace. Visitors read scores
 * and badges without an account; buying and submitting need one.
 */
Route::get('/', function () {
    return view('welcome', [
        'featured' => Artifact::where('status', Artifact::STATUS_LISTED)
            ->orderByDesc('created_at')
            ->first(),
        'rules' => Rule::all(),
    ]);
})->name('home');

Route::get('/marketplace', [MarketplaceController::class, 'index'])->name('marketplace');

/*
 * WorkOS AuthKit sign-in through the shared Albert Pass WorkOS application.
 */
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
 * Signed-in area. /artifacts/create is registered before /artifacts/{artifact}
 * so "create" is never read as an artifact id.
 */
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/artifacts/create', [ArtifactController::class, 'create'])->name('artifacts.create');
    Route::post('/artifacts/create', [ArtifactController::class, 'store'])->name('artifacts.store');
    Route::get('/artifacts/{artifact}/edit', [ArtifactController::class, 'edit'])->name('artifacts.edit');
    Route::put('/artifacts/{artifact}', [ArtifactController::class, 'update'])->name('artifacts.update');
    Route::delete('/artifacts/{artifact}', [ArtifactController::class, 'destroy'])->name('artifacts.delete');
    Route::post('/artifacts/{artifact}/buy', [ArtifactController::class, 'buy'])->name('artifacts.buy');

    Route::get('/creator', [CreatorController::class, 'dashboard'])->name('creator.dashboard');
    Route::get('/creator/artifacts/{artifact}/orders', [CreatorController::class, 'orders'])->name('creator.orders');

    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/packet', [OrderController::class, 'packet'])->name('orders.packet');
    Route::post('/orders/{order}/retry', [OrderController::class, 'retry'])->name('orders.retry');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});

/*
 * The artifact detail page is public, so it comes last: the create/edit
 * routes above are matched first.
 */
Route::get('/artifacts/{artifact}', [ArtifactController::class, 'show'])->name('artifacts.show');
