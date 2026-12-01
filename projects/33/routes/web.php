<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CalculatorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ReviewQueueController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\ToolController;
use App\Models\ConversionRule;
use App\Models\Tool;
use Illuminate\Support\Facades\Route;

/*
 * Public: the landing page (ranked tool cards + calculator preview) and the
 * calculator itself. A visitor never needs an account to run a calculation.
 */
Route::get('/', function () {
    return view('welcome', [
        'tools' => Tool::publicCards(),
        'cta' => ConversionRule::forCondition('valid_calculation'),
    ]);
})->name('home');

Route::get('/calculator', [CalculatorController::class, 'index'])->name('calculator');
Route::post('/calculator', [CalculatorController::class, 'calculate'])->name('calculator.calculate');

/*
 * WorkOS AuthKit sign-in through the ONE shared Albert Pass WorkOS
 * application; ToolRank registers only its own redirect URL under it.
 */
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
 * Signed-in area: workspace, registry, template pack, review booking,
 * billing, account.
 */
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Tool registry: add, edit, delete; total score is recomputed on save.
    Route::get('/tools', [ToolController::class, 'index'])->name('tools');
    Route::post('/tools', [ToolController::class, 'store'])->name('tools.store');
    Route::get('/tools/{tool}', [ToolController::class, 'edit'])->name('tools.edit');
    Route::put('/tools/{tool}', [ToolController::class, 'update'])->name('tools.update');
    Route::delete('/tools/{tool}', [ToolController::class, 'destroy'])->name('tools.delete');

    // Template pack: locked until a paid Stripe order exists.
    Route::get('/templates', [TemplateController::class, 'index'])->name('templates');
    Route::post('/templates/buy', [TemplateController::class, 'buy'])->name('templates.buy');
    Route::get('/templates/download/{file}', [TemplateController::class, 'download'])->name('templates.download');

    // Rate review: pick a slot, pay $126, the admin works the queue.
    Route::get('/review', [ReviewController::class, 'index'])->name('review');
    Route::post('/review/book', [ReviewController::class, 'book'])->name('review.book');
    Route::get('/review/queue', [ReviewQueueController::class, 'index'])->name('review.queue');
    Route::post('/review/queue/{review}/status', [ReviewQueueController::class, 'updateStatus'])->name('review.queue.status');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/buy', [BillingController::class, 'buy'])->name('billing.buy');
    Route::post('/billing/orders/{order}/cancel', [BillingController::class, 'cancelOrder'])->name('billing.orders.cancel');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});
