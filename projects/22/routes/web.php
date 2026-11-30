<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

// Public landing page: app name, one current action, neighborhood/goal
// pickers, sign in, and "Start a business listing".
Route::get('/', [LandingController::class, 'index'])->name('home');

// WorkOS AuthKit sign-in flow (shared Albert Pass application).
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Signed-in area. Guests hitting any of these are redirected to /login.
Route::middleware(['auth'])->group(function () {
    // Dashboard: next action, real-time selector refresh, mark done + proof.
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/next', [DashboardController::class, 'nextAction'])->name('dashboard.next');
    Route::post('/dashboard/complete', [DashboardController::class, 'complete'])->name('dashboard.complete');

    // Action journal.
    Route::get('/journal', [JournalController::class, 'index'])->name('journal');
    Route::post('/journal/{userAction}/proof', [JournalController::class, 'addProof'])->name('journal.proof');
    Route::get('/journal/{userAction}/photo', [JournalController::class, 'photo'])->name('journal.photo');

    // Settings/account: neighborhood, goal, email, promo unlock.
    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/unlock', [SettingsController::class, 'unlock'])->name('settings.unlock');

    // Billing: the $25/mo business subscription and the optional $5 pack.
    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/pack', [BillingController::class, 'buyPack'])->name('billing.pack');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');

    // Business listing: create the draft, then pay through Stripe Checkout.
    Route::get('/listing', [ListingController::class, 'show'])->name('listing');
    Route::post('/listing', [ListingController::class, 'store'])->name('listing.store');
});
