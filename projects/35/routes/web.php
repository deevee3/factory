<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\RsvpController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\VenueController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public: landing page and place listings (PRD core flow, no account needed)
|--------------------------------------------------------------------------
*/
Route::get('/', [PlaceController::class, 'landing'])->name('home');
Route::get('/places', [PlaceController::class, 'index'])->name('places.index');
Route::get('/places/{place}', [PlaceController::class, 'show'])->name('places.show');

/*
|--------------------------------------------------------------------------
| Sign in: WorkOS AuthKit through the shared Albert Pass application
|--------------------------------------------------------------------------
*/
Route::get('/sign-in', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
|--------------------------------------------------------------------------
| Signed in: dashboard, RSVPs, settings
|--------------------------------------------------------------------------
*/
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard')->middleware('auth');
Route::get('/rsvps', [RsvpController::class, 'index'])->name('rsvps.index')->middleware('auth');
Route::post('/rsvps/{rsvp}/cancel', [RsvpController::class, 'cancel'])->name('rsvps.cancel')->middleware('auth');
Route::get('/settings', [SettingsController::class, 'show'])->name('settings')->middleware('auth');
Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update')->middleware('auth');

/*
|--------------------------------------------------------------------------
| Signed in: joining a place (PRD join / RSVP / bring-a-friend rules)
|--------------------------------------------------------------------------
*/
Route::post('/places/{place}/rsvp', [PlaceController::class, 'rsvp'])->name('places.rsvp')->middleware('auth');
Route::post('/places/{place}/cancel-rsvp', [PlaceController::class, 'cancelRsvp'])->name('places.cancel-rsvp')->middleware('auth');
Route::post('/places/{place}/bring-friend', [PlaceController::class, 'bringFriend'])->name('places.bring-friend')->middleware('auth');

/*
|--------------------------------------------------------------------------
| Venue host: dashboard, listing editor, claims
|--------------------------------------------------------------------------
*/
Route::get('/venue/dashboard', [VenueController::class, 'dashboard'])->name('venue.dashboard')->middleware('auth');
Route::get('/venue/claim', [VenueController::class, 'claim'])->name('venue.claim')->middleware('auth');
Route::post('/venue/claim', [VenueController::class, 'storeClaim'])->name('venue.claim.store')->middleware('auth');
Route::get('/venue/listings/{place}', [VenueController::class, 'edit'])->name('venue.editor')->middleware('auth');
Route::post('/venue/listings/{place}', [VenueController::class, 'update'])->name('venue.listings.update')->middleware('auth');

/*
|--------------------------------------------------------------------------
| Billing (Laravel Cashier + Stripe webhooks at POST /stripe/webhook)
|--------------------------------------------------------------------------
*/
Route::get('/billing', [BillingController::class, 'index'])->name('billing')->middleware('auth');
Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe')->middleware('auth');
Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal')->middleware('auth');
Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel')->middleware('auth');
Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success')->middleware('auth');
Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel')->middleware('auth');
