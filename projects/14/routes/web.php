<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AskController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CuratorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\SettingsController;
use App\Models\Recommendation;
use Illuminate\Support\Facades\Route;

/*
 * Public: the landing page and the health check. Visitors never need an
 * account to read the sample picks.
 */
Route::get('/', function () {
    return view('welcome', [
        'samples' => Recommendation::samples(6),
    ]);
})->name('home');

Route::get('/health', [HealthController::class, 'index'])->name('health');

/*
 * WorkOS AuthKit sign-in through the shared Albert Pass application. This app
 * registers only its own callback URL (/auth/workos/callback) under it.
 */
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/auth/workos/callback', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
 * Signed-in area: the ask loop, the curator tools, profile, billing, invoices.
 */
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/asks', [AskController::class, 'create'])->name('asks.create');
    Route::post('/asks', [AskController::class, 'store'])->name('asks.store');
    Route::get('/asks/{ask}', [AskController::class, 'show'])->name('asks.show');
    Route::get('/asks/{ask}/recommendation', [AskController::class, 'recommendation'])->name('asks.recommendation');
    Route::post('/asks/{ask}/rate', [AskController::class, 'rate'])->name('asks.rate');

    Route::get('/history', [HistoryController::class, 'index'])->name('history');

    Route::get('/curator/queue', [CuratorController::class, 'queue'])->name('curator.queue');
    Route::post('/curator/queue/{ask}/answer', [CuratorController::class, 'answer'])->name('curator.answer');
    Route::post('/curator/queue/{ask}/note', [CuratorController::class, 'note'])->name('curator.note');

    Route::get('/library', [LibraryController::class, 'index'])->name('library.index');
    Route::post('/library', [LibraryController::class, 'store'])->name('library.store');
    Route::put('/library/{recommendation}', [LibraryController::class, 'update'])->name('library.update');
    Route::delete('/library/{recommendation}', [LibraryController::class, 'destroy'])->name('library.destroy');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');

    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});
