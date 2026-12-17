<?php

use App\Http\Controllers\BaliNowController;
use App\Http\Controllers\BookingTrackingController;
use App\Http\Controllers\CustomerAccountController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\CustomerBookingClaimController;
use App\Http\Controllers\GeneralReviewController;
use App\Http\Controllers\OrderCheckoutController;
use App\Http\Controllers\ProductCatalogController;
use App\Http\Controllers\ReviewRequestController;
use App\Http\Controllers\TransferBookingController;
use App\Http\Controllers\TransferCatalogController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ProductCatalogController::class, 'index'])->name('catalog.index');
Route::get('/catalog', [ProductCatalogController::class, 'all'])->name('catalog.all');
Route::get('/destinations', [ProductCatalogController::class, 'destinations'])->name('destinations.index');
Route::get('/destinations/{destination:slug}', [ProductCatalogController::class, 'destination'])->name('destinations.show');
Route::get('/bali-now', [BaliNowController::class, 'index'])->name('bali-now.index');
Route::get('/bali-now/{article:slug}', [BaliNowController::class, 'show'])->name('bali-now.show');
Route::get('/transfers', [TransferCatalogController::class, 'index'])->name('transfers.index');
Route::get('/transfer-places', [TransferBookingController::class, 'searchPlaces'])
    ->middleware('throttle:30,1')
    ->name('transfer-places.search');
Route::get('/transfer-route-price', [TransferBookingController::class, 'routePrice'])
    ->middleware('throttle:30,1')
    ->name('transfer-route-price');
Route::get('/transfers/{airportTransfer:slug}', [TransferCatalogController::class, 'show'])->name('transfers.show');
Route::post('/transfer-bookings', [TransferBookingController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('transfer-bookings.store');
Route::get('/transfer-booking-confirmation', [TransferBookingController::class, 'confirmation'])
    ->name('transfer-booking.confirmation');
Route::get('/products/{type}/{slug}', [ProductCatalogController::class, 'show'])->name('products.show');
Route::get('/products/{type}/{slug}/checkout', [OrderCheckoutController::class, 'create'])->name('orders.create');
Route::post('/products/{type}/{slug}/orders', [OrderCheckoutController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('orders.store');
Route::get('/order-confirmation', [OrderCheckoutController::class, 'confirmation'])
    ->name('orders.confirmation');
Route::get('/r/{reviewRequest:token}', [ReviewRequestController::class, 'show'])
    ->name('reviews.show');
Route::post('/r/{reviewRequest:token}', [ReviewRequestController::class, 'submit'])
    ->middleware('throttle:5,1')
    ->name('reviews.submit');
Route::get('/review', [GeneralReviewController::class, 'create'])->name('general-reviews.create');
Route::post('/review', [GeneralReviewController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('general-reviews.store');

Route::get('/login', [CustomerAuthController::class, 'login'])->name('login');
Route::post('/login', [CustomerAuthController::class, 'authenticate'])->middleware('throttle:10,1')->name('customer.login');
Route::post('/booking-tracking', BookingTrackingController::class)->middleware('throttle:booking-tracking')->name('booking-tracking');
Route::get('/register', [CustomerAuthController::class, 'register'])->name('customer.register');
Route::post('/register', [CustomerAuthController::class, 'store'])->middleware('throttle:10,1')->name('customer.register.store');
Route::get('/login/google', [CustomerAuthController::class, 'googleRedirect'])->name('customer.google');
Route::get('/login/google/callback', [CustomerAuthController::class, 'googleCallback'])->name('customer.google.callback');
Route::get('/forgot-password', [CustomerAuthController::class, 'forgotPassword'])->name('customer.password.request');
Route::post('/forgot-password', [CustomerAuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('customer.password.email');
Route::get('/reset-password/{token}', [CustomerAuthController::class, 'resetPassword'])->name('customer.password.reset');
Route::post('/reset-password', [CustomerAuthController::class, 'updatePassword'])->middleware('throttle:10,1')->name('customer.password.update');
Route::middleware('auth:customer')->group(function () {
    Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('customer.logout');
    Route::get('/account', [CustomerAccountController::class, 'show'])->name('customer.account');
    Route::patch('/account', [CustomerAccountController::class, 'update'])->name('customer.account.update');
    Route::put('/account/password', [CustomerAccountController::class, 'password'])->name('customer.account.password');
    Route::post('/account/claims', [CustomerBookingClaimController::class, 'request'])->middleware('throttle:5,1')->name('customer.claim.request');
    Route::get('/account/claims/{type}/{id}', [CustomerBookingClaimController::class, 'show'])->middleware('signed:relative')->name('customer.claim.show');
    Route::post('/account/claims/{type}/{id}', [CustomerBookingClaimController::class, 'confirm'])->middleware('signed:relative')->name('customer.claim.confirm');
});
