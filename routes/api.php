<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Pos\AvailabilityController;
use App\Http\Controllers\Api\Pos\BootstrapController;
use App\Http\Controllers\Api\Pos\CashFlowController;
use App\Http\Controllers\Api\Pos\CheckoutController;
use App\Http\Controllers\Api\Pos\CustomerController;
use App\Http\Controllers\Api\Pos\MenuSalesController;
use App\Http\Controllers\Api\Pos\OpenBillController;
use App\Http\Controllers\Api\Pos\ShiftController;
use App\Http\Controllers\Api\Pos\TransactionController;
use App\Http\Controllers\Api\Webhook\TelegramOwnerWebhookController;
use App\Http\Controllers\Api\Webhook\TelegramWebhookController;
use App\Http\Controllers\AppReleaseController;
use App\Http\Controllers\MidtransWebhookController;
use Illuminate\Support\Facades\Route;

// Public Webhooks per Tenant (Strictly scoped by {tenant:slug})
Route::post('/webhooks/midtrans/{tenant:slug}', MidtransWebhookController::class)
    ->middleware(['tenant.slug'])
    ->name('api.webhooks.midtrans');

Route::middleware(['throttle:60,1', 'tenant.slug', 'tenant.active', 'tenant.feature:telegram'])->group(function () {
    Route::post('/webhooks/telegram/{tenant:slug}', [TelegramWebhookController::class, 'handleWebhook'])
        ->name('api.webhooks.telegram');
    Route::post('/webhooks/telegram-owner/{tenant:slug}', [TelegramOwnerWebhookController::class, 'handleWebhook'])
        ->name('api.webhooks.telegram-owner');
});

// Public POS App Version Check (In-App Update tanpa Play Store)
Route::get('/app/version', [AppReleaseController::class, 'latestVersion'])
    ->middleware('throttle:120,1')
    ->name('api.app.version');

// Public POS App Auth (Wajib menyertakan tenant_slug / header X-Tenant-Slug)
Route::prefix('auth')->group(function () {
    Route::get('/cashiers', [AuthController::class, 'getCashiers'])->middleware('throttle:60,1');
    Route::post('/pin-login', [AuthController::class, 'pinLogin'])->middleware('throttle:30,1');
});

// Protected Multi-Tenant POS APIs (Sanctum + Tenant Isolation + Active Subscription)
Route::middleware(['auth:sanctum', 'tenant.auth', 'tenant.active'])->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::prefix('menu-sales')->group(function () {
        Route::get('/', [MenuSalesController::class, 'index']);
        Route::get('/top', [MenuSalesController::class, 'topSelling']);
        Route::get('/categories', [MenuSalesController::class, 'categorySales']);
        Route::get('/{id}', [MenuSalesController::class, 'detail']);
    });

    Route::prefix('pos')->group(function () {
        Route::get('/bootstrap', [BootstrapController::class, 'bootstrap']);
        Route::get('/addons', [BootstrapController::class, 'getAddons'])->middleware('tenant.feature:inventory_hpp');

        Route::prefix('customers')->middleware('tenant.feature:loyalty')->group(function () {
            Route::get('/', [CustomerController::class, 'index']);
            Route::get('/search', [CustomerController::class, 'search']);
            Route::post('/', [CustomerController::class, 'store']);
            Route::get('/{id}', [CustomerController::class, 'show']);
        });

        Route::prefix('menu-sales')->group(function () {
            Route::get('/', [MenuSalesController::class, 'index']);
            Route::get('/top', [MenuSalesController::class, 'topSelling']);
            Route::get('/categories', [MenuSalesController::class, 'categorySales']);
            Route::get('/{id}', [MenuSalesController::class, 'detail']);
        });

        Route::get('/shift/current', [ShiftController::class, 'currentShift']);
        Route::post('/shift/start', [ShiftController::class, 'startShift']);
        Route::post('/shift/end', [ShiftController::class, 'endShift']);

        Route::prefix('cash-flow')->group(function () {
            Route::get('/categories', [CashFlowController::class, 'getCategories']);
            Route::get('/current', [CashFlowController::class, 'getCurrentShiftMovements']);
            Route::post('/', [CashFlowController::class, 'storeShiftMovement']);
            Route::get('/{id}/receipt', [CashFlowController::class, 'getReceiptPayload']);
        });

        Route::post('/checkout', [CheckoutController::class, 'checkout'])->middleware('throttle:60,1');
        Route::post('/sync-offline', [CheckoutController::class, 'syncOffline'])->middleware('throttle:60,1');

        Route::get('/transactions/today', [TransactionController::class, 'todayTransactions']);
        Route::get('/transactions/{id}/receipt', [TransactionController::class, 'getReceiptData']);
        Route::match(['put', 'post'], '/transactions/{id}/payment-method', [TransactionController::class, 'updatePaymentMethod']);

        Route::get('/open-bills', [OpenBillController::class, 'getOpenBills']);
        Route::post('/open-bills', [OpenBillController::class, 'saveOpenBill']);
        Route::get('/open-bills/{id}', [OpenBillController::class, 'getOpenBillDetail']);
        Route::post('/open-bills/{id}/cancel', [OpenBillController::class, 'cancelOpenBill']);

        Route::get('/availability', [AvailabilityController::class, 'getAvailability']);
        Route::post('/products/{id}/toggle-availability', [AvailabilityController::class, 'toggleProductAvailability']);
        Route::post('/categories/{id}/toggle-availability', [AvailabilityController::class, 'toggleCategoryAvailability']);
    });
});
