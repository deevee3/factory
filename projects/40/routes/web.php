<?php

use App\Http\Controllers\AdminReviewController;
use App\Http\Controllers\ActionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\CoupleController;
use App\Http\Controllers\ConflictController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SummaryController;
use Illuminate\Support\Facades\Route;

// Public: landing page with pricing and the Albert Pass sign-in button.
Route::get('/', function () {
    return view('welcome');
})->name('home');

// WorkOS AuthKit sign-in flow (shared Albert Pass application).
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Signed-in area: every page in the PRD's App pages table.
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Couple profile.
    Route::get('/couple', [CoupleController::class, 'show'])->name('couple.show');
    Route::post('/couple', [CoupleController::class, 'update'])->name('couple.update');

    // Daily check-in.
    Route::get('/check-in', [CheckInController::class, 'show'])->name('check-in.show');
    Route::post('/check-in', [CheckInController::class, 'store'])->name('check-in.store');

    // Conflict mode.
    Route::get('/conflict', [ConflictController::class, 'show'])->name('conflict.show');
    Route::post('/conflict', [ConflictController::class, 'store'])->name('conflict.store');

    // Suggested action.
    Route::get('/actions/{action}', [ActionController::class, 'show'])->name('action.show');
    Route::post('/actions/{action}/complete', [ActionController::class, 'complete'])->name('action.complete');
    Route::post('/actions/{action}/reflection', [ActionController::class, 'reflect'])->name('action.reflect');

    // Weekly and monthly summaries.
    Route::get('/summary/weekly', [SummaryController::class, 'weekly'])->name('summary.weekly');
    Route::get('/summary/monthly', [SummaryController::class, 'monthly'])->name('summary.monthly');

    // Settings/account.
    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // Billing (Stripe, this app's own Pilot price).
    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');
    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');

    // Export (Pilot plan).
    Route::get('/export', [ExportController::class, 'show'])->name('export.show');
    Route::get('/export/csv', [ExportController::class, 'csv'])->name('export.csv');

    // Admin review (Den staff only).
    Route::get('/admin/reviews', [AdminReviewController::class, 'index'])->name('admin.reviews');
    Route::post('/admin/reviews/{summary}', [AdminReviewController::class, 'review'])->name('admin.review');
});
