<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\AuthorController;
use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\PublisherController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReviewController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/reset-password/{token}', function (Request $request, string $token) {
    $validated = $request->validate(['email' => ['required', 'email', 'max:191']]);

    return view('auth.reset-password', ['token' => $token, 'email' => $validated['email']]);
})->name('password.reset');
Route::view('/payment/return', 'payments.return')->name('payment.return');

// Redirect root to Admin Dashboard (or Login if guest)
Route::get('/', fn () => redirect()->route('admin.dashboard'));

Route::prefix('admin')->name('admin.')->group(function () {
    // Authentication
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    });

    // Protected Admin Area
    Route::middleware(['auth', 'admin.access'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        // Change password (available to all authenticated admin/staff)
        Route::get('/profile/password', [ProfileController::class, 'editPassword'])->name('profile.password');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

        // Dashboard
        Route::get('/', [DashboardController::class, 'index'])
            ->middleware('permission:dashboard')
            ->name('dashboard');

        // Books CRUD
        Route::resource('books', BookController::class)->middleware('permission:books');

        // Categories CRUD
        Route::resource('categories', CategoryController::class)->except(['show'])->middleware('permission:categories');

        // Authors CRUD
        Route::resource('authors', AuthorController::class)->except(['show'])->middleware('permission:authors');

        // Publishers CRUD
        Route::resource('publishers', PublisherController::class)->except(['show'])->middleware('permission:publishers');

        // Customers
        Route::prefix('customers')->name('customers.')->middleware('permission:customers')->group(function () {
            Route::get('/', [CustomerController::class, 'index'])->name('index');
            Route::get('/{customer}', [CustomerController::class, 'show'])->name('show');
            Route::patch('/{customer}/toggle-status', [CustomerController::class, 'toggleStatus'])->name('toggle-status');
        });

        // Orders
        Route::prefix('orders')->name('orders.')->middleware('permission:orders')->group(function () {
            Route::get('/', [OrderController::class, 'index'])->name('index');
            Route::get('/{order}', [OrderController::class, 'show'])->name('show');
            Route::patch('/{order}/status', [OrderController::class, 'updateStatus'])->name('update-status');
            Route::patch('/{order}/tracking', [OrderController::class, 'updateTracking'])->name('update-tracking');
            Route::patch('/{order}/payment-status', [OrderController::class, 'updatePaymentStatus'])->name('update-payment-status');
            Route::post('/{order}/cancel', [OrderController::class, 'cancel'])->name('cancel');
            Route::get('/{order}/invoice', [OrderController::class, 'invoice'])->name('invoice');
        });

        // Inventory
        Route::prefix('inventory')->name('inventory.')->middleware('permission:inventory')->group(function () {
            Route::get('/', [InventoryController::class, 'index'])->name('index');
            Route::get('/history', [InventoryController::class, 'history'])->name('history');
            Route::post('/import', [InventoryController::class, 'import'])->name('import');
            Route::post('/adjust', [InventoryController::class, 'adjust'])->name('adjust');
        });

        // Promotions (Admin permission)
        Route::resource('promotions', PromotionController::class)->except(['show'])->middleware('permission:promotions');

        // Reviews
        Route::prefix('reviews')->name('reviews.')->middleware('permission:reviews')->group(function () {
            Route::get('/', [ReviewController::class, 'index'])->name('index');
            Route::patch('/{review}/toggle-visibility', [ReviewController::class, 'toggleVisibility'])->name('toggle-visibility');
            Route::delete('/{review}', [ReviewController::class, 'destroy'])->name('destroy');
        });

        // Reports & Statistics (Admin permission)
        Route::prefix('reports')->name('reports.')->middleware('permission:reports')->group(function () {
            Route::get('/', [ReportController::class, 'index'])->name('index');
            Route::get('/export-csv', [ReportController::class, 'exportCsv'])->name('export-csv');
        });

        // Admin & Staff Account Management (Admin-only)
        Route::resource('accounts', AccountController::class)->except(['show'])->middleware('permission:users');
    });
});
