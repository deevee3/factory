<?php

use App\Http\Controllers\ArtifactController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuditHistoryController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExitPlanController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ReviewQueueController;
use App\Http\Controllers\SampleController;
use App\Http\Controllers\SettingsController;
use App\Models\Deliverable;
use App\Models\Rule;
use App\Models\AuditSample;
use App\Services\AuditScoring;
use Illuminate\Support\Facades\Route;

/*
 * Public pages: the landing page (the problem, the sample score from the seed
 * rules, pricing) and the sample audit. A visitor never needs an account to
 * read them.
 */
Route::get('/', function () {
    $samples = AuditSample::ordered();

    return view('welcome', [
        'samples' => $samples,
        'score' => AuditScoring::fakeWorkScore($samples),
        'patterns' => AuditScoring::topPatterns($samples),
        'rules' => Rule::ordered(),
        'deliverables' => Deliverable::all(),
    ]);
})->name('home');

Route::get('/sample', [SampleController::class, 'show'])->name('sample');

/*
 * WorkOS AuthKit sign-in through the shared Albert Pass application.
 * "Start audit" on the landing page links to /audit; the auth middleware sends
 * a visitor to /login, and a signed-in user lands straight in the audit.
 */
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
 * Signed-in area: audit, exit plan, artifact, review request, history,
 * settings, billing, and the staff review queue.
 */
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/audit', [AuditController::class, 'index'])->name('audit');
    Route::post('/audit', [AuditController::class, 'store'])->name('audit.store');
    Route::get('/audit/{audit}', [AuditController::class, 'show'])->name('audit.show');
    Route::post('/audit/{audit}/tasks', [AuditController::class, 'addTask'])->name('audit.tasks.add');
    Route::delete('/audit/{audit}/tasks/{task}', [AuditController::class, 'deleteTask'])->name('audit.tasks.delete');
    Route::post('/audit/{audit}/save', [AuditController::class, 'save'])->name('audit.save');
    Route::post('/audit/{audit}/export', [AuditController::class, 'export'])->name('audit.export');

    Route::get('/audits', [AuditHistoryController::class, 'index'])->name('audits');
    Route::delete('/audits/{audit}', [AuditHistoryController::class, 'destroy'])->name('audits.delete');

    Route::get('/exit-plan', [ExitPlanController::class, 'index'])->name('exit-plan');
    Route::get('/exit-plan/{plan}', [ExitPlanController::class, 'show'])->name('exit-plan.show');
    Route::get('/exit-plan/{plan}/export', [ExitPlanController::class, 'export'])->name('exit-plan.export');
    Route::post('/exit-plan/{plan}/unlock', [ExitPlanController::class, 'unlock'])->name('exit-plan.unlock');

    Route::get('/artifacts', [ArtifactController::class, 'index'])->name('artifacts');
    Route::post('/artifacts', [ArtifactController::class, 'store'])->name('artifacts.store');
    Route::get('/artifacts/{artifact}', [ArtifactController::class, 'show'])->name('artifacts.show');
    Route::post('/artifacts/{artifact}/review', [ArtifactController::class, 'submitReview'])->name('artifacts.review');

    Route::get('/reviews/{review}', [ReviewController::class, 'show'])->name('reviews.show');
    Route::post('/reviews/{review}/schedule', [ReviewController::class, 'schedule'])->name('reviews.schedule');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/buy', [BillingController::class, 'buy'])->name('billing.buy');
    Route::post('/billing/orders/{order}/retry', [BillingController::class, 'retry'])->name('billing.retry');
    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');

    // Staff-only: the reviewer works the queue from here.
    Route::get('/review-queue', [ReviewQueueController::class, 'index'])->name('review-queue');
    Route::post('/review-queue/{review}/accept', [ReviewQueueController::class, 'accept'])->name('review-queue.accept');
    Route::post('/review-queue/{review}/complete', [ReviewQueueController::class, 'complete'])->name('review-queue.complete');
    Route::post('/review-queue/{review}/note', [ReviewQueueController::class, 'note'])->name('review-queue.note');
});
