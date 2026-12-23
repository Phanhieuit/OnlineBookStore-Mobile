<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BannerController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\PromotionController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\TrackingController;
use Illuminate\Support\Facades\Route;

// Public endpoints for React Native mobile client
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('api.login');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:registration')->name('api.register');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:password-email')->name('api.forgot-password');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:6,1')->name('api.reset-password');

Route::get('/books', [BookController::class, 'index'])->name('api.books.index');
Route::get('/books/{id}', [BookController::class, 'show'])->whereNumber('id')->name('api.books.show');
Route::get('/categories', [CategoryController::class, 'index'])->name('api.categories.index');
Route::get('/promotions', [PromotionController::class, 'index'])->name('api.promotions.index');
Route::post('/promotions/validate', [PromotionController::class, 'validateCode'])->name('api.promotions.validate');

// Authenticated endpoints (Laravel Sanctum)
Route::middleware(['auth:sanctum', 'active.account'])->group(function () {
    Route::post('/logout-all', [AuthController::class, 'logoutAll']);
    Route::get('/cart', [CartController::class, 'show']);
    Route::put('/cart', [CartController::class, 'update']);
    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::put('/favorites/{book}', [FavoriteController::class, 'store'])->whereNumber('book');
    Route::delete('/favorites/{book}', [FavoriteController::class, 'destroy'])->whereNumber('book');
    Route::post('/books/{book}/reviews', [ReviewController::class, 'store'])->whereNumber('book')->middleware('throttle:10,1');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->whereNumber('review');
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'read'])->whereNumber('id');
    Route::match(['get', 'put'], '/user/preferences', [NotificationController::class, 'preferences']);
    Route::match(['post', 'delete'], '/user/push-devices', [NotificationController::class, 'device']);
    Route::patch('/user/addresses/{id}', [ProfileController::class, 'updateAddress'])->whereNumber('id');
    Route::post('/user/avatar', [ProfileController::class, 'avatar']);
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::post('/change-password', [AuthController::class, 'changePassword'])->name('api.change-password');

    Route::get('/user/profile', [ProfileController::class, 'show'])->name('api.user.profile');
    Route::put('/user/profile', [ProfileController::class, 'update'])->name('api.user.profile.update');
    Route::post('/user/addresses', [ProfileController::class, 'storeAddress'])->name('api.user.addresses.store');
    Route::patch('/user/addresses/{id}/default', [ProfileController::class, 'setDefaultAddress'])->whereNumber('id')->name('api.user.addresses.default');
    Route::delete('/user/addresses/{id}', [ProfileController::class, 'deleteAddress'])->whereNumber('id')->name('api.user.addresses.destroy');

    Route::get('/orders', [OrderController::class, 'index'])->name('api.orders.index');
    Route::get('/orders/{id}', [OrderController::class, 'show'])->whereNumber('id')->name('api.orders.show');
    Route::post('/orders', [OrderController::class, 'store'])->name('api.orders.store');
    Route::post('/orders/{id}/cancel', [OrderController::class, 'cancel'])->whereNumber('id')->name('api.orders.cancel');
});
Route::get('/books/{book}/reviews', [ReviewController::class, 'index'])->whereNumber('book');
Route::get('/payment-methods', [PaymentController::class, 'methods']);
Route::get('/banners', [BannerController::class, 'index']);
Route::get('/payments/vnpay/ipn', [PaymentController::class, 'vnpay']);
Route::post('/payments/momo/ipn', [PaymentController::class, 'momo']);
Route::middleware(['auth:sanctum', 'active.account'])->group(function () {
    Route::get('/payments', [PaymentController::class, 'index']);
    Route::post('/orders/{id}/payments', [PaymentController::class, 'start'])->whereNumber('id')->middleware('throttle:10,1');
    Route::get('/orders/{id}/tracking', [TrackingController::class, 'show'])->whereNumber('id');
    Route::patch('/admin/orders/{id}/tracking', [TrackingController::class, 'update'])->whereNumber('id');
    Route::post('/admin/banners', [BannerController::class, 'store']);
    Route::patch('/admin/banners/{id}', [BannerController::class, 'update'])->whereNumber('id');
    Route::delete('/admin/banners/{id}', [BannerController::class, 'destroy'])->whereNumber('id');
});
