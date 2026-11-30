<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\GearIssueController;
use App\Http\Controllers\LogbookController;
use App\Http\Controllers\MarketPriceController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\RuleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TripController;
use App\Models\Recommendation;
use App\Models\Rule;
use App\Models\Trip;
use Illuminate\Support\Facades\Route;

/*
 * Public: the landing page. Visitors read the seeded sample trips and the
 * recommendation the rule engine produced from them — no account needed.
 */
Route::get('/', function () {
    return view('welcome', [
        'rules' => Rule::orderBy('priority')->get(),
        'sampleTrips' => Trip::sampleTrips(),
        'sampleRecommendations' => Recommendation::whereHas('trip', fn ($query) => $query->whereNull('user_id'))
            ->orderBy('id')
            ->take(3)
            ->get(),
    ]);
})->name('home');

/*
 * WorkOS AuthKit sign-in through the shared Albert Pass application: this app
 * registers only its own callback/redirect URL under it.
 */
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
 * Signed-in area: trip log, recommendations, gear issues, market prices,
 * season logbook, review requests, export, settings, billing.
 */
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/trips/create', [TripController::class, 'create'])->name('trips.create');
    Route::post('/trips', [TripController::class, 'store'])->name('trips.store');
    Route::get('/trips/{trip}', [TripController::class, 'show'])->name('trips.show');
    Route::get('/trips/{trip}/edit', [TripController::class, 'edit'])->name('trips.edit');
    Route::put('/trips/{trip}', [TripController::class, 'update'])->name('trips.update');
    Route::delete('/trips/{trip}', [TripController::class, 'destroy'])->name('trips.delete');
    Route::post('/trips/{trip}/outcome', [TripController::class, 'markOutcome'])->name('trips.outcome');

    Route::get('/recommendations', [RecommendationController::class, 'index'])->name('recommendations');

    Route::get('/gear-issues', [GearIssueController::class, 'index'])->name('gear_issues.index');
    Route::post('/gear-issues', [GearIssueController::class, 'store'])->name('gear_issues.store');
    Route::post('/gear-issues/{issue}/fix', [GearIssueController::class, 'fix'])->name('gear_issues.fix');

    Route::get('/market-prices', [MarketPriceController::class, 'index'])->name('market_prices.index');
    Route::post('/market-prices', [MarketPriceController::class, 'store'])->name('market_prices.store');

    Route::get('/logbook', [LogbookController::class, 'index'])->name('logbook');

    Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
    Route::post('/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::post('/reviews/note', [ReviewController::class, 'note'])->name('reviews.note');

    // Co-op rule table: project owner/admin only.
    Route::get('/rules', [RuleController::class, 'index'])->name('rules.index');
    Route::post('/rules', [RuleController::class, 'store'])->name('rules.store');
    Route::put('/rules/{rule}', [RuleController::class, 'update'])->name('rules.update');
    Route::delete('/rules/{rule}', [RuleController::class, 'destroy'])->name('rules.delete');

    Route::get('/export', [ExportController::class, 'index'])->name('export.index');
    Route::get('/export/csv', [ExportController::class, 'csv'])->name('export.csv');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});
