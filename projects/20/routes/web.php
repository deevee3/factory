<?php

use App\Http\Controllers\ArtifactController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ReviewQueueController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SprintController;
use Illuminate\Support\Facades\Route;

// Public landing page: the sprint model and a sample sprint preview.
Route::get('/', [LandingController::class, 'index'])->name('home');

// WorkOS AuthKit sign-in (the shared Albert Pass application).
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Signed-in area. All routes here require a WorkOS-authenticated session.
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Sprint builder and sprint detail.
    Route::get('/sprints/create', [SprintController::class, 'create'])->name('sprints.create');
    Route::post('/sprints', [SprintController::class, 'store'])->name('sprints.store');
    Route::get('/sprints/{sprint}', [SprintController::class, 'show'])->name('sprints.show');
    Route::post('/sprints/{sprint}/tasks/{item}', [SprintController::class, 'toggleTask'])->name('sprints.task.toggle');
    Route::post('/sprints/{sprint}/checkpoint', [SprintController::class, 'checkpoint'])->name('sprints.checkpoint');
    Route::post('/sprints/{sprint}/artifact', [SprintController::class, 'storeArtifact'])->name('sprints.artifact');
    Route::post('/sprints/{sprint}/reflection', [SprintController::class, 'storeReflection'])->name('sprints.reflection');

    // Artifact review and the staff reviewer queue.
    Route::get('/artifacts/{artifact}', [ArtifactController::class, 'show'])->name('artifacts.show');
    Route::post('/artifacts/{artifact}/review', [ArtifactController::class, 'review'])->name('artifacts.review');
    Route::get('/review-queue', [ReviewQueueController::class, 'index'])->name('review.queue');

    // Settings / account.
    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::get('/settings/export', [SettingsController::class, 'export'])->name('settings.export');

    // Billing (Stripe Cashier) — SprintLoop's own plans.
    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');
    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});
