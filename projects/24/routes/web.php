<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DrawController;
use App\Http\Controllers\SavedItemController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\WeeklySetController;
use App\Models\Item;
use Illuminate\Support\Facades\Route;

// Public landing page: the thesis, a prompt, pricing, and sign-in.
Route::get('/', function () {
    return view('welcome', [
        'deckSize' => count(Item::baseDeck()),
    ]);
})->name('home');

// WorkOS AuthKit sign-in flow (shared Albert Pass application).
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// "Surprise me" from the landing page. Guests are sent to WorkOS sign-in
// with the prompt kept in the query string; signed-in users draw now.
Route::get('/draw', [DrawController::class, 'draw'])->name('draw');

// Signed-in area.
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Discovery Draw.
    Route::get('/draws/{draw}', [DrawController::class, 'show'])->name('draws.show');
    Route::post('/draws/{draw}/react', [DrawController::class, 'react'])->name('draws.react');

    // Draw History.
    Route::get('/history', [DrawController::class, 'history'])->name('history');

    // Saved Items.
    Route::get('/saved', [SavedItemController::class, 'index'])->name('saved');
    Route::delete('/saved/{saved}', [SavedItemController::class, 'destroy'])->name('saved.destroy');
    Route::get('/saved/export', [SavedItemController::class, 'export'])->name('saved.export');

    // Weekly Card Sets (Pilot plan).
    Route::get('/weekly', [WeeklySetController::class, 'index'])->name('weekly');
    Route::get('/weekly/{set}', [WeeklySetController::class, 'show'])->name('weekly.show');
    Route::get('/weekly/{set}/export', [WeeklySetController::class, 'export'])->name('weekly.export');

    // Settings / Account.
    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // Billing (Stripe Cashier).
    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');
    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});
