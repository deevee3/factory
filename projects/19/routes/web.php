<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliverableController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ReviewerController;
use App\Http\Controllers\RulesController;
use App\Http\Controllers\SettingsController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureReviewer;
use App\Models\Deliverable;
use App\Models\Rule;
use App\Models\SeedDatum;
use Illuminate\Support\Facades\Route;

/*
 | Public: the landing page (what paid human review means, the pricing, the
 | rules, and the sample signed-off deliverable) and the rules page. A visitor
 | never needs an account to read them.
 */
Route::get('/', function () {
    return view('welcome', [
        'plans' => config('theme.plans'),
        'typeRules' => Rule::deliverableTypeRules(),
        'liabilityRules' => Rule::liabilityRules(),
        'sampleDeliverable' => Deliverable::where('status', 'signed_off')
            ->whereNotNull('assigned_reviewer_id')
            ->orderBy('updated_at', 'desc')
            ->orderBy('id', 'desc')
            ->first(),
        'sampleHumanName' => SeedDatum::value('Sample human name'),
        'sampleIncidentResponse' => SeedDatum::value('Sample incident response'),
    ]);
})->name('home');

Route::get('/rules', [RulesController::class, 'index'])->name('rules');

/*
 | WorkOS AuthKit sign-in through the shared Albert Pass application. This app
 | registers only its own callback URL under Albert Pass.
 */
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
 | Signed-in area: deliverables, the review queue, incidents, billing, and the
 | account. Reviewer onboarding and the audit log are admin-only.
 */
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/deliverables/create', [DeliverableController::class, 'create'])->name('deliverables.create');
    Route::post('/deliverables', [DeliverableController::class, 'store'])->name('deliverables.store');
    Route::get('/deliverables/{deliverable}', [DeliverableController::class, 'show'])->name('deliverables.show');
    Route::post('/deliverables/{deliverable}/pay', [DeliverableController::class, 'pay'])->name('deliverables.pay');

    // Review queue and sign-off — the named human's side of the loop.
    Route::get('/queue', [ReviewController::class, 'index'])->name('queue')->middleware(EnsureReviewer::class);
    Route::post('/deliverables/{deliverable}/review', [ReviewController::class, 'markReviewed'])->name('deliverables.review')->middleware(EnsureReviewer::class);
    Route::post('/deliverables/{deliverable}/sign-off', [ReviewController::class, 'signOff'])->name('deliverables.sign-off')->middleware(EnsureReviewer::class);

    // Incident reporting and response.
    Route::get('/deliverables/{deliverable}/incidents/create', [IncidentController::class, 'create'])->name('incidents.create');
    Route::post('/deliverables/{deliverable}/incidents', [IncidentController::class, 'store'])->name('incidents.store');
    Route::get('/incidents/{incident}', [IncidentController::class, 'show'])->name('incidents.show');
    Route::post('/incidents/{incident}/respond', [IncidentController::class, 'respond'])->name('incidents.respond');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');
    Route::get('/billing/history', [BillingController::class, 'history'])->name('payments.history');
    Route::post('/payments/{payment}/retry', [BillingController::class, 'retryPayment'])->name('payments.retry');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');

    // Reviewer onboarding, profiles, and assignment.
    Route::get('/reviewers', [ReviewerController::class, 'index'])->name('reviewers.index')->middleware(EnsureAdmin::class);
    Route::post('/reviewers', [ReviewerController::class, 'store'])->name('reviewers.store')->middleware(EnsureAdmin::class);
    Route::post('/reviewers/{reviewer}/deactivate', [ReviewerController::class, 'deactivate'])->name('reviewers.deactivate')->middleware(EnsureAdmin::class);
    Route::post('/reviewers/{reviewer}/activate', [ReviewerController::class, 'activate'])->name('reviewers.activate')->middleware(EnsureAdmin::class);
    Route::post('/deliverables/{deliverable}/assign', [ReviewerController::class, 'assign'])->name('deliverables.assign')->middleware(EnsureAdmin::class);

    Route::get('/reviewers/{reviewer}', [ReviewerController::class, 'show'])->name('reviewers.show');
    Route::post('/reviewers/{reviewer}/availability', [ReviewerController::class, 'updateAvailability'])->name('reviewers.availability')->middleware(EnsureAdmin::class);

    Route::get('/admin/audit', [AuditController::class, 'index'])->name('audit')->middleware(EnsureAdmin::class);
});
