<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\PackController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SettingsController;
use App\Models\ContentType;
use App\Models\ReflectionRule;
use Illuminate\Support\Facades\Route;

/*
 * Public landing page: the problem, how the loop works, and the sample
 * content/reflection rules from the shared database. Visitors can read the
 * rules and see the sample data; nothing can be saved without signing in.
 */
Route::get('/', function () {
    return view('welcome', [
        'contentTypes' => ContentType::list(),
        'rules' => ReflectionRule::orderBy('min_distractions')->get(),
    ]);
})->name('home');

/*
 * WorkOS AuthKit sign-in. Every factory app signs in through the one shared
 * Albert Pass WorkOS application; this app registers only its own redirect
 * URL under it.
 */
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
 * Signed-in area: sessions, history, pack, settings, billing. A guest hitting
 * any of these is redirected to /login.
 */
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::post('/sessions', [SessionController::class, 'store'])->name('sessions.store');
    Route::get('/sessions/{session}', [SessionController::class, 'show'])->name('sessions.show');
    Route::post('/sessions/{session}/distraction', [SessionController::class, 'logDistraction'])->name('sessions.distraction');
    Route::post('/sessions/{session}/end', [SessionController::class, 'end'])->name('sessions.end');

    Route::get('/history', [HistoryController::class, 'index'])->name('history');
    Route::get('/history/export', [HistoryController::class, 'export'])->name('history.export');
    Route::delete('/history/{session}', [HistoryController::class, 'destroy'])->name('history.delete');

    Route::get('/pack', [PackController::class, 'index'])->name('pack');
    Route::post('/pack/items/{item}/start', [PackController::class, 'start'])->name('pack.start');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/buy-pack', [BillingController::class, 'buy'])->name('billing.buy');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});
