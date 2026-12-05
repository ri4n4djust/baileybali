<?php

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
