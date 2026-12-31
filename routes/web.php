<?php

use App\Http\Controllers\AppReleaseController;
use App\Http\Controllers\AuthController;
use App\Livewire\Addons\AddonIndex;
use App\Livewire\Analytics\AnalyticsIndex;
use App\Livewire\Billing\BillingIndex;
use App\Livewire\CashFlow\CashFlowIndex;
use App\Livewire\Categories\CategoryIndex;
use App\Livewire\Customers\CustomerManager;
use App\Livewire\Dashboard;
use App\Livewire\Hpp\HppIndex;
use App\Livewire\Ingredients\IngredientIndex;
use App\Livewire\Member\MemberLookup;
use App\Livewire\Pos\PosIndex;
use App\Livewire\Products\ProductIndex;
use App\Livewire\Reports\ReportIndex;
use App\Livewire\Reports\ShiftIndex;
use App\Livewire\SelfOrder\MenuPage;
use App\Livewire\Settings\SettingIndex;
use App\Livewire\StockManagement\StockIndex;
use App\Livewire\SuperAdmin\AdminDashboard;
use App\Livewire\SuperAdmin\AppReleaseManager;
use App\Livewire\SuperAdmin\PlanManager;
use App\Livewire\SuperAdmin\PlatformSettingManager;
use App\Livewire\SuperAdmin\SubscriptionManager;
use App\Livewire\SuperAdmin\TenantManager;
use App\Livewire\Transactions\TransactionIndex;
use App\Livewire\Users\UserIndex;
use App\Models\Plan;
use Illuminate\Support\Facades\Route;

// 1. Landing Page SaaS
Route::get('/', function () {
    $plans = Plan::query()->where('is_active', true)->orderBy('price_monthly')->get();

    return view('marketing.landing', compact('plans'));
})->name('landing');

// 1B. Public APK Download (permanent URL for QR Code & in-app update)
Route::get('/download/pos-apk', [AppReleaseController::class, 'download'])
    ->name('app.download-apk');

// 1C. Public Manual Book / Panduan Penggunaan
Route::view('/panduan', 'marketing.panduan')->name('panduan');

// 2. Auth & Onboarding Tenant
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetOtp'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password', [AuthController::class, 'showResetPassword'])->name('password.reset.form');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/verify-otp', [AuthController::class, 'showVerifyOtp'])->name('verification.otp.notice');
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('verification.otp.verify');
    Route::post('/verify-otp/resend', [AuthController::class, 'resendOtp'])->middleware('throttle:5,1')->name('verification.otp.resend');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// 3. Super Admin Panel
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'super.admin'])
    ->group(function () {
        Route::get('/', AdminDashboard::class)->name('dashboard');
        Route::get('/tenants', TenantManager::class)->name('tenants');
        Route::get('/subscriptions', SubscriptionManager::class)->name('subscriptions');
        Route::get('/plans', PlanManager::class)->name('plans');
        Route::get('/app-releases', AppReleaseManager::class)->name('app-releases');
        Route::get('/platform-settings', PlatformSettingManager::class)->name('platform-settings');
    });

// 4A. Tenant Billing (accessible even if expired/suspended so owner can renew)
Route::prefix('app')
    ->middleware(['auth', 'tenant.auth', 'tenant.owner'])
    ->group(function () {
        Route::get('/billing', BillingIndex::class)->name('app.billing');
    });

// 4. Tenant App Back Office (100% noli_coffee UI, Multi-Tenant Scoped)
Route::prefix('app')
    ->middleware(['auth', 'tenant.auth', 'tenant.active'])
    ->group(function () {
        Route::get('/', Dashboard::class)->name('app.dashboard');
        Route::get('/dashboard', Dashboard::class)->name('dashboard');
        Route::get('/pos', PosIndex::class)->name('pos.index');
        Route::get('/transactions', TransactionIndex::class)->name('transactions.index');
        Route::get('/shifts', ShiftIndex::class)->name('shifts.index');
        Route::get('/products', ProductIndex::class)->name('products.index');
        Route::get('/categories', CategoryIndex::class)->name('categories.index');
        Route::get('/customers', CustomerManager::class)->middleware('tenant.feature:loyalty')->name('customers.index');

        // Owner / Admin-only Back Office routes (RBAC)
        Route::middleware(['tenant.owner'])->group(function () {
            Route::get('/addons', AddonIndex::class)->middleware('tenant.feature:inventory_hpp')->name('addons.index');
            Route::get('/ingredients', IngredientIndex::class)->middleware('tenant.feature:inventory_hpp')->name('ingredients.index');
            Route::get('/hpp', HppIndex::class)->middleware('tenant.feature:inventory_hpp')->name('hpp.index');
            Route::get('/analytics', AnalyticsIndex::class)->name('analytics.index');
            Route::get('/reports', ReportIndex::class)->name('reports.index');
            Route::get('/stock-management', StockIndex::class)->name('stock-management.index');
            Route::get('/cash-flow', CashFlowIndex::class)->name('cash-flow.index');
            Route::get('/users', UserIndex::class)->name('users.index');
            Route::get('/settings', SettingIndex::class)->name('settings.index');
        });

        // Alias routes for backward compatibility
        Route::get('/pos-alias', fn () => redirect()->route('pos.index'))->name('app.pos');
        Route::get('/catalog', fn () => redirect()->route('products.index'))->name('app.catalog');
        Route::get('/inventory', fn () => redirect()->route('hpp.index'))->name('app.inventory');
        Route::get('/shifts-alias', fn () => redirect()->route('shifts.index'))->name('app.shifts');
        Route::get('/transactions-alias', fn () => redirect()->route('transactions.index'))->name('app.transactions');
        Route::get('/customers-alias', fn () => redirect()->route('customers.index'))->name('app.customers');
        Route::get('/users-alias', fn () => redirect()->route('users.index'))->name('app.users');
        Route::get('/settings-alias', fn () => redirect()->route('settings.index'))->name('app.settings');
    });

// 5. Public Member Point Checker per Tenant
Route::get('/member/{tenant:slug}', MemberLookup::class)
    ->middleware(['tenant.slug', 'tenant.active'])
    ->name('member.lookup');

// 6. Public Self-Order Menu per Tenant
Route::prefix('order/{tenant:slug}')
    ->name('self-order.')
    ->middleware(['tenant.slug', 'tenant.active'])
    ->group(function () {
        Route::get('/', MenuPage::class)->name('menu');
    });
