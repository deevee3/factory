<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\SavedItemController;
use App\Http\Controllers\SettingsController;
use App\Models\Neighborhood;
use App\Services\LocalOnlyRule;
use Illuminate\Support\Facades\Route;

/*
 * Public pages: the landing page, the neighborhood directory, and item detail.
 * A visitor never needs an account to read the local-only directory.
 */
Route::get('/', function (LocalOnlyRule $rule) {
    $items = $rule->visibleItems();

    return view('welcome', [
        'neighborhoods' => Neighborhood::where('is_active', true)->orderBy('name')->get(),
        'featuredItems' => $items->filter(fn ($item): bool => $item->isFeatured()),
        'items' => $items->take(6),
    ]);
})->name('home');

Route::get('/directory', [DirectoryController::class, 'index'])->name('directory');
Route::get('/items/{item}', [DirectoryController::class, 'show'])->name('items.show');

/*
 * Sign-in through the shared Albert Pass WorkOS application (one WorkOS
 * application for every factory app; this app registers only its own
 * callback URL under it).
 */
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
 * Signed-in area: saves, submissions, the business dashboard, billing, and
 * account settings.
 */
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::post('/items/{item}/save', [DirectoryController::class, 'save'])->name('items.save');
    Route::get('/saved', [SavedItemController::class, 'index'])->name('saved');
    Route::delete('/saved/{save}', [SavedItemController::class, 'remove'])->name('saved.remove');

    Route::get('/listings/new', [ListingController::class, 'create'])->name('listings.create');
    Route::post('/listings', [ListingController::class, 'store'])->name('listings.store');

    Route::get('/business', [BusinessController::class, 'index'])->name('business');
    Route::put('/business/listings/{listing}', [BusinessController::class, 'updateStory'])->name('business.story');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});
