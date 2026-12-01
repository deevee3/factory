<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CooldownController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepositLimitController;
use App\Http\Controllers\LossController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\WeeklyReviewController;
use App\Http\Middleware\RequirePaidPlan;
use App\Models\PlatformFee;
use App\Models\User;
use App\Services\HangoverRules;
use Illuminate\Support\Facades\Route;

/*
 * Public: the landing page. A visitor needs no account to read the hangover
 * cost tool and the seeded Marcus sample result.
 */
Route::get('/', function () {
    $sampleUser = User::where('email', HangoverRules::SAMPLE_USER_EMAIL)->first();
    $sampleLoss = $sampleUser?->latestLoss();

    return view('welcome', [
        'sampleLoss' => $sampleLoss,
        'sampleCost' => $sampleLoss ? $sampleLoss->cost() : null,
        'sampleBreakdown' => $sampleLoss ? HangoverRules::costBreakdown($sampleLoss) : null,
        'sampleRisk' => $sampleUser ? HangoverRules::recordRiskFlag($sampleUser) : null,
        'sampleRecommendation' => $sampleLoss ? HangoverRules::recommendation($sampleLoss, $sampleUser) : null,
        'platforms' => PlatformFee::orderBy('platform')->get(),
    ]);
})->name('home');

/*
 * WorkOS AuthKit sign-in through the shared Albert Pass application (one
 * WorkOS application for every factory app; this app registers only its own
 * redirect URL under it).
 */
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
 * Signed-in: the core loop. Log a hangover, see the calculated cost and risk
 * flag, choose a cooldown action, mark the pause complete.
 */
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/logs/create', [LossController::class, 'create'])->name('logs.create');
    Route::post('/logs', [LossController::class, 'store'])->name('logs.store');
    Route::delete('/logs/{id}', [LossController::class, 'destroy'])->name('logs.delete');

    Route::get('/cooldown', [CooldownController::class, 'index'])->name('cooldown');
    Route::get('/cooldown/{id}', [CooldownController::class, 'index'])->name('cooldown.loss');
    Route::post('/cooldown/{id}/action', [CooldownController::class, 'choose'])->name('cooldown.action');
    Route::post('/cooldown/actions/{action}/complete', [CooldownController::class, 'complete'])->name('cooldown.complete');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/pilot', [BillingController::class, 'pilot'])->name('billing.pilot');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});

/*
 * Paid (Hangover Recovery $9/mo or a Gamblers Anonymous pilot seat): the full
 * logbook, the deposit-limit due list, and the weekly review. A free, cancelled,
 * or past-due account is sent to the billing page instead.
 */
Route::middleware(['auth', RequirePaidPlan::class])->group(function () {
    Route::get('/logbook', [LossController::class, 'index'])->name('logbook');
    Route::get('/deposit-limits', [DepositLimitController::class, 'index'])->name('deposit-limits');
    Route::post('/deposit-limits', [DepositLimitController::class, 'store'])->name('deposit-limits.store');
    Route::post('/deposit-limits/{id}/set', [DepositLimitController::class, 'markSet'])->name('deposit-limits.set');
    Route::delete('/deposit-limits/{id}', [DepositLimitController::class, 'destroy'])->name('deposit-limits.delete');
    Route::get('/weekly-review', [WeeklyReviewController::class, 'index'])->name('weekly-review');
});
