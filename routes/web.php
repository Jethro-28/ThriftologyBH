<?php

use App\Http\Controllers\BackofficeDataController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('LandingPage'))->name('landing');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/cart', fn () => Inertia::render('LandingPage'))->name('cart');
    Route::get('/checkout', fn () => Inertia::render('LandingPage'))->name('checkout');
        Route::get('/tracking', fn () => Inertia::render('LandingPage'))->name('tracking');
        Route::get('/bidding-status', fn () => Inertia::render('LandingPage'))->name('bidding-status');
        Route::get('/vouchers', fn () => Inertia::render('LandingPage'))->name('vouchers');

    Route::get('/dashboard', function (Request $request) {
        return match ($request->user()?->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'finance' => redirect()->route('finance.dashboard'),
            'logistics' => redirect()->route('logistics.dashboard'),
            default => Inertia::render('LandingPage'),
        };
    })->name('dashboard');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/dashboard', fn () => Inertia::render('Admin/Dashboard'))->name('dashboard');
        Route::get('/users', fn () => Inertia::render('Admin/Users'))->name('users');
        Route::get('/products', fn () => Inertia::render('Admin/Products'))->name('products');
        Route::get('/auctions', fn () => Inertia::render('Admin/Auctions'))->name('auctions');
        Route::get('/orders', fn () => Inertia::render('Admin/Orders'))->name('orders');
        Route::get('/reviews', fn () => Inertia::render('Admin/Reviews'))->name('reviews');
        Route::get('/payments', fn () => Inertia::render('Admin/Payments'))->name('payments');
        Route::get('/vouchers', fn () => Inertia::render('Admin/Vouchers'))->name('vouchers');
        Route::get('/reports', fn () => Inertia::render('Admin/Reports'))->name('reports');
        Route::get('/delivery', fn () => Inertia::render('Admin/Delivery'))->name('delivery');
        Route::get('/logs', fn () => Inertia::render('Admin/Logs'))->name('logs');
    });

    Route::prefix('finance')->name('finance.')->middleware('role:finance')->group(function () {
        Route::get('/dashboard', fn () => Inertia::render('Finance/Dashboard'))->name('dashboard');
        Route::get('/payments', fn () => Inertia::render('Finance/Payments'))->name('payments');
        Route::get('/reports', fn () => Inertia::render('Finance/Reports'))->name('reports');
    });

    Route::prefix('logistics')->name('logistics.')->middleware('role:logistics')->group(function () {
        Route::get('/dashboard', fn () => Inertia::render('Logistics/Dashboard'))->name('dashboard');
        Route::get('/orders', fn () => Inertia::render('Logistics/Orders'))->name('orders');
        Route::get('/delivery', fn () => Inertia::render('Logistics/Delivery'))->name('delivery');
    });

    Route::prefix('backoffice')->name('backoffice.')->group(function () {
        Route::get('/stats', [BackofficeDataController::class, 'stats'])->name('stats');

        Route::middleware('role:admin')->group(function () {
            Route::get('/users', [BackofficeDataController::class, 'usersIndex'])->name('users.index');
            Route::post('/users', [BackofficeDataController::class, 'usersStore'])->name('users.store');
            Route::put('/users/{user}', [BackofficeDataController::class, 'usersUpdate'])->name('users.update');
            Route::delete('/users/{user}', [BackofficeDataController::class, 'usersDestroy'])->name('users.destroy');

            Route::get('/products', [BackofficeDataController::class, 'productsIndex'])->name('products.index');
            Route::post('/products', [BackofficeDataController::class, 'productsStore'])->name('products.store');
            Route::post('/products/{product}', [BackofficeDataController::class, 'productsUpdate'])->name('products.update');
            Route::delete('/products/{product}', [BackofficeDataController::class, 'productsDestroy'])->name('products.destroy');

            Route::get('/auctions', [BackofficeDataController::class, 'auctionsIndex'])->name('auctions.index');
            Route::post('/auctions', [BackofficeDataController::class, 'auctionsStore'])->name('auctions.store');
            Route::post('/auctions/{product}', [BackofficeDataController::class, 'auctionsUpdate'])->name('auctions.update');
            Route::delete('/auctions/{product}', [BackofficeDataController::class, 'auctionsDestroy'])->name('auctions.destroy');

            Route::get('/login-logs', [BackofficeDataController::class, 'loginLogsIndex'])->name('login-logs.index');

            Route::get('/vouchers', [BackofficeDataController::class, 'vouchersIndex'])->name('vouchers.index');
            Route::post('/vouchers', [BackofficeDataController::class, 'vouchersStore'])->name('vouchers.store');
            Route::put('/vouchers/{voucher}', [BackofficeDataController::class, 'vouchersUpdate'])->name('vouchers.update');
            Route::delete('/vouchers/{voucher}', [BackofficeDataController::class, 'vouchersDestroy'])->name('vouchers.destroy');
        });

        Route::middleware('role:admin,logistics')->group(function () {
            Route::get('/orders', [BackofficeDataController::class, 'ordersIndex'])->name('orders.index');
            Route::patch('/orders/{order}', [BackofficeDataController::class, 'ordersUpdate'])->name('orders.update');

            Route::get('/delivery', [BackofficeDataController::class, 'deliveryIndex'])->name('delivery.index');
            Route::patch('/delivery/{order}', [BackofficeDataController::class, 'deliveryUpdate'])->name('delivery.update');
        });

        Route::middleware('role:admin,finance')->group(function () {
            Route::get('/payments', [BackofficeDataController::class, 'paymentsIndex'])->name('payments.index');
            Route::patch('/payments/{order}', [BackofficeDataController::class, 'paymentsUpdate'])->name('payments.update');
            Route::get('/reports', [BackofficeDataController::class, 'reportsIndex'])->name('reports.index');
        });
    });
});
