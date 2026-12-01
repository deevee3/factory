<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StripeWebhookController;
use App\Models\Assessment;
use App\Models\IncomeEstimate;
use App\Models\Path;
use App\Models\Rule;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public pages
|--------------------------------------------------------------------------
|
| The landing page explains the second-act problem, shows the sample plan
| from the seeded dataset, and links to sign-in and billing.
*/

Route::get('/', function () {
    return view('welcome', [
        'samples' => Assessment::samples(),
        'paths' => Path::all(),
        'rules' => Rule::ordered(),
        'estimates' => IncomeEstimate::all(),
        'plans' => config('second_act.plans'),
    ]);
})->name('home');

/*
|--------------------------------------------------------------------------
| Sign in — the shared Albert Pass WorkOS application
|--------------------------------------------------------------------------
|
| Every factory app signs in through the one Albert Pass WorkOS application;
| this app only registers its own callback URL under it:
|   /auth/callback/second-act  (WORKOS_CALLBACK_URL in .env)
*/

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/auth/callback/second-act', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
|--------------------------------------------------------------------------
| Stripe webhook (per-app): POST /webhooks/stripe/second-act
|--------------------------------------------------------------------------
|
| Signature verified in the controller against STRIPE_WEBHOOK_SECRET, so CSRF
| is skipped here — Stripe signs the payload, the browser does not.
*/

Route::post(config('second_act.webhook_path'), [StripeWebhookController::class, 'handle'])
    ->name('stripe.webhook');

/*
|--------------------------------------------------------------------------
| Signed-in area
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Assessment: 10 questions, saved to the shared database, rule engine runs.
    Route::get('/assessments/new', [AssessmentController::class, 'create'])->name('assessments.create');
    Route::post('/assessments', [AssessmentController::class, 'store'])->name('assessments.store');
    Route::get('/assessments', [AssessmentController::class, 'index'])->name('assessments.history');
    Route::get('/assessments/{assessment}/export', [AssessmentController::class, 'export'])->name('assessments.export');

    // Plan and checklist.
    Route::get('/plan', [PlanController::class, 'index'])->name('plan');
    Route::get('/plan/{assessment}', [PlanController::class, 'show'])->name('plan.show');
    Route::get('/checklist', [ChecklistController::class, 'index'])->name('checklist');
    Route::post('/checklist/items/{item}', [ChecklistController::class, 'complete'])->name('checklist.complete');

    // Human review of the first income experiment.
    Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews');
    Route::post('/reviews', [ReviewController::class, 'store'])->name('reviews.store');

    // Monthly check-in for subscribers.
    Route::get('/check-ins', [CheckInController::class, 'index'])->name('checkins');
    Route::post('/check-ins', [CheckInController::class, 'store'])->name('checkins.store');

    // Account.
    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // Billing.
    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');
    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');

    // Staff-only review queue.
    Route::middleware('staff')->group(function () {
        Route::get('/admin/review-queue', [AdminController::class, 'index'])->name('admin.queue');
        Route::post('/admin/reviews/{review}/note', [AdminController::class, 'addNote'])->name('admin.review.note');
        Route::post('/admin/reviews/{review}/complete', [AdminController::class, 'complete'])->name('admin.review.complete');
    });
});
