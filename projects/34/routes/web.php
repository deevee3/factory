<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SwapPlanController;
use App\Http\Controllers\TrackerController;
use App\Models\Item;
use App\Models\Rule;
use Illuminate\Support\Facades\Route;

/*
 * Public: the landing page (what the app does, three sample items, pricing,
 * sign-in) and the disclaimer/help page. Visitors never need an account to
 * read the sample dataset.
 */
Route::get('/', function () {
    return view('welcome', [
        'rules' => Rule::ordered(),
        'samples' => Item::where('source_type', 'sample')
            ->orderBy('score', 'desc')
            ->limit(3)
            ->get(),
    ]);
})->name('home');

Route::get('/help', [HelpController::class, 'index'])->name('help');

/*
 * WorkOS AuthKit sign-in through the shared Albert Pass application. This app
 * registers only its own callback URL under Albert Pass; there is no per-app
 * WorkOS client id or API key.
 */
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
 * Item detail is reachable without an account for the sample items (the
 * landing page links to them); the controller sends everything else to
 * sign-in. Registered after the lookup routes so /items stays the lookup page.
 */
Route::get('/items/{item}', [ItemController::class, 'show'])->name('items.show');

/*
 * Signed-in area: lookup, saving, swaps, plans, tracking, history, settings,
 * billing.
 */
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/items', [ItemController::class, 'index'])->name('items.index');
    Route::post('/items', [ItemController::class, 'store'])->name('items.store');
    Route::post('/items/{item}/save', [ItemController::class, 'save'])->name('items.save');
    Route::post('/items/{item}/swap', [SwapPlanController::class, 'trySwap'])->name('items.swap');

    Route::get('/plans', [SwapPlanController::class, 'index'])->name('plans.index');
    Route::post('/plans', [SwapPlanController::class, 'store'])->name('plans.store');
    Route::post('/plans/steps/{step}/done', [SwapPlanController::class, 'markDone'])->name('plans.step.done');

    Route::get('/tracker', [TrackerController::class, 'index'])->name('tracker.index');
    Route::post('/feelings', [TrackerController::class, 'store'])->name('feelings.store');

    Route::get('/history', [HistoryController::class, 'index'])->name('history.index');
    Route::delete('/history/saved/{savedItem}', [HistoryController::class, 'deleteSavedItem'])->name('history.saved.delete');
    Route::delete('/history/logs/{log}', [HistoryController::class, 'deleteLog'])->name('history.logs.delete');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::get('/settings/export', [SettingsController::class, 'export'])->name('settings.export');
    Route::delete('/settings/data', [SettingsController::class, 'deleteData'])->name('settings.delete-data');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});
